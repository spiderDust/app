<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261219201708 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE credit ALTER category DROP DEFAULT');
        $this->addSql('ALTER TABLE credit ALTER job DROP DEFAULT');
        $this->addSql('ALTER TABLE credit ALTER category TYPE INT USING category::integer');
        $this->addSql('ALTER TABLE credit ALTER job TYPE INT USING job::integer');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE credit ALTER category TYPE VARCHAR(32) USING category::text');
        $this->addSql('ALTER TABLE credit ALTER job TYPE VARCHAR(255) USING job::text');
    }
}
