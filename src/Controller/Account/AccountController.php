<?php

declare(strict_types=1);

namespace App\Controller\Account;

use App\Entity\Bookmark;
use App\Entity\Comment;
use App\Entity\Title;
use App\Entity\User;
use App\Entity\UserList;
use App\Entity\WatchedTitle;
use App\Enum\WatchedStatus;
use App\Form\CommentType;
use App\Form\UserListType;
use App\Form\WatchedTitleType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\SluggerInterface;

#[Route('/account')]
final class AccountController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly SluggerInterface $slugger,
    ) {
    }

    #[Route('', name: 'app_account')]
    public function index(): Response
    {
        $user = $this->currentUser();

        return $this->render('account/index.html.twig', [
            'watched' => $user->getWatchedTitles(),
            'bookmarks' => $user->getBookmarks(),
            'lists' => $user->getUserLists(),
            'comments' => $user->getComments(),
        ]);
    }

    #[Route('/lists/new', name: 'app_account_list_new', methods: ['GET', 'POST'])]
    public function newList(Request $request): Response
    {
        $list = new UserList();
        $form = $this->createForm(UserListType::class, $list);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $list
                ->setOwner($this->currentUser())
                ->setSlug($this->slugger->slug((string) $list->getName())->lower()->toString());

            $this->entityManager->persist($list);
            $this->entityManager->flush();

            return $this->redirectToRoute('app_account');
        }

        return $this->render('account/list_form.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/lists/{id}', name: 'app_account_list_show', requirements: ['id' => '\d+'])]
    public function showList(UserList $list): Response
    {
        $this->denyAccess($list->getOwner());

        return $this->render('account/list_show.html.twig', [
            'list' => $list,
        ]);
    }

    #[Route('/watched/{id}', name: 'app_account_watched_toggle', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function toggleWatched(Title $title, Request $request): Response
    {
        $this->checkCsrf($request);
        $user = $this->currentUser();
        $repository = $this->entityManager->getRepository(WatchedTitle::class);
        $watched = $repository->findOneBy(['owner' => $user, 'title' => $title]);

        if (null === $watched) {
            $watched = new WatchedTitle()
                ->setOwner($user)
                ->setTitle($title)
                ->setStatus(WatchedStatus::Wishlist);
            $this->entityManager->persist($watched);
        } else {
            $this->entityManager->remove($watched);
        }

        $this->entityManager->flush();

        return $this->redirectToRoute('app_title_show', ['id' => $title->getId()]);
    }

    #[Route('/watched/{id}/edit', name: 'app_account_watched_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function editWatched(WatchedTitle $watched, Request $request): Response
    {
        $this->denyAccess($watched->getOwner());

        $form = $this->createForm(WatchedTitleType::class, $watched);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->flush();

            return $this->redirectToRoute('app_account');
        }

        return $this->render('account/watched_form.html.twig', [
            'form' => $form,
            'watched' => $watched,
        ]);
    }

    #[Route('/bookmarks/{id}', name: 'app_account_bookmark_toggle', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function toggleBookmark(Title $title, Request $request): Response
    {
        $this->checkCsrf($request);
        $user = $this->currentUser();
        $repository = $this->entityManager->getRepository(Bookmark::class);
        $bookmark = $repository->findOneBy(['owner' => $user, 'title' => $title]);

        if (null === $bookmark) {
            $bookmark = new Bookmark()->setOwner($user)->setTitle($title);
            $this->entityManager->persist($bookmark);
        } else {
            $this->entityManager->remove($bookmark);
        }

        $this->entityManager->flush();

        return $this->redirectToRoute('app_title_show', ['id' => $title->getId()]);
    }

    #[Route('/comments/{id}/new', name: 'app_account_comment_new', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function newComment(Title $title, Request $request): Response
    {
        $comment = new Comment()->setOwner($this->currentUser())->setTitle($title);
        $form = $this->createForm(CommentType::class, $comment);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->persist($comment);
            $this->entityManager->flush();

            return $this->redirectToRoute('app_title_show', ['id' => $title->getId()]);
        }

        return $this->render('account/comment_form.html.twig', [
            'form' => $form,
            'title' => $title,
        ]);
    }

    #[Route('/comments/{id}/delete', name: 'app_account_comment_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function deleteComment(Comment $comment, Request $request): Response
    {
        $this->denyAccess($comment->getOwner());
        $this->checkCsrf($request);

        $this->entityManager->remove($comment);
        $this->entityManager->flush();

        return $this->redirectToRoute('app_account');
    }

    private function currentUser(): User
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return $user;
    }

    private function denyAccess(?User $owner): void
    {
        if ($owner !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }
    }

    private function checkCsrf(Request $request): void
    {
        if (!$this->isCsrfTokenValid('account', (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }
    }
}
