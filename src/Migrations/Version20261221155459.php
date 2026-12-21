<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261221155459 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add indexes for title sort columns and credit title/category lookup';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE INDEX idx_credit_title_category ON credit (title_id, category)');
        $this->addSql('CREATE INDEX idx_title_release_date ON title (release_date)');
        $this->addSql('CREATE INDEX idx_title_first_air_date ON title (first_air_date)');
        $this->addSql('CREATE INDEX idx_title_created_at ON title (created_at)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP INDEX idx_credit_title_category');
        $this->addSql('DROP INDEX idx_title_release_date');
        $this->addSql('DROP INDEX idx_title_first_air_date');
        $this->addSql('DROP INDEX idx_title_created_at');
    }
}
