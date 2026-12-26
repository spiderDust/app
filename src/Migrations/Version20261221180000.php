<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261221180000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add full-text search vectors to title and title_translation';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE title ADD COLUMN search_vector tsvector');
        $this->addSql("UPDATE title SET search_vector = to_tsvector('simple', coalesce(name, '') || ' ' || coalesce(original_name, '') || ' ' || coalesce(overview, ''))");
        $this->addSql('CREATE INDEX idx_title_search_vector ON title USING GIN (search_vector)');
        $this->addSql("
            CREATE OR REPLACE FUNCTION title_search_vector_update() RETURNS trigger AS $$
            BEGIN
                NEW.search_vector := to_tsvector('simple',
                    coalesce(NEW.name, '') || ' ' ||
                    coalesce(NEW.original_name, '') || ' ' ||
                    coalesce(NEW.overview, '')
                );
                RETURN NEW;
            END;
            $$ LANGUAGE plpgsql
        ");
        $this->addSql('
            CREATE TRIGGER title_search_vector_trigger
            BEFORE INSERT OR UPDATE OF name, original_name, overview
            ON title
            FOR EACH ROW EXECUTE FUNCTION title_search_vector_update()
        ');

        $this->addSql('ALTER TABLE title_translation ADD COLUMN search_vector tsvector');
        $this->addSql("UPDATE title_translation SET search_vector = to_tsvector('simple', coalesce(name, '') || ' ' || coalesce(overview, ''))");
        $this->addSql('CREATE INDEX idx_title_translation_search_vector ON title_translation USING GIN (search_vector)');
        $this->addSql("
            CREATE OR REPLACE FUNCTION title_translation_search_vector_update() RETURNS trigger AS $$
            BEGIN
                NEW.search_vector := to_tsvector('simple',
                    coalesce(NEW.name, '') || ' ' ||
                    coalesce(NEW.overview, '')
                );
                RETURN NEW;
            END;
            $$ LANGUAGE plpgsql
        ");
        $this->addSql('
            CREATE TRIGGER title_translation_search_vector_trigger
            BEFORE INSERT OR UPDATE OF name, overview
            ON title_translation
            FOR EACH ROW EXECUTE FUNCTION title_translation_search_vector_update()
        ');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TRIGGER IF EXISTS title_translation_search_vector_trigger ON title_translation');
        $this->addSql('DROP FUNCTION IF EXISTS title_translation_search_vector_update');
        $this->addSql('DROP INDEX IF EXISTS idx_title_translation_search_vector');
        $this->addSql('ALTER TABLE title_translation DROP COLUMN search_vector');
        $this->addSql('DROP TRIGGER IF EXISTS title_search_vector_trigger ON title');
        $this->addSql('DROP FUNCTION IF EXISTS title_search_vector_update');
        $this->addSql('DROP INDEX IF EXISTS idx_title_search_vector');
        $this->addSql('ALTER TABLE title DROP COLUMN search_vector');
    }
}
