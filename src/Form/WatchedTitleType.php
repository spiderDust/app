<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\WatchedTitle;
use App\Enum\WatchedStatus;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/** @extends AbstractType<WatchedTitle> */
class WatchedTitleType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('status', ChoiceType::class, [
                'label' => 'Status',
                'choices' => WatchedStatus::cases(),
                'choice_label' => static fn (WatchedStatus $status): string => $status->name,
                'choice_value' => static fn (WatchedStatus $status): string => $status->name,
            ])
            ->add('watchedAt', DateTimeType::class, [
                'label' => 'Watched At',
                'widget' => 'single_text',
                'required' => false,
            ])
            ->add('note', TextType::class, [
                'label' => 'Note',
                'required' => false,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => WatchedTitle::class,
        ]);
    }
}
