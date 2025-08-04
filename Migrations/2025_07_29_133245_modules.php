<?php

use Mgx\Slimdb\Migration\Migration;
use Mgx\Slimdb\TableBlueprint;

class Modules extends Migration
{
    public function up()
    {
        // Migration kodunuz buraya
         $this->create('modules', function (TableBlueprint $table) {

            $table->id();
            $table->string('name', 100)->unique();
            $table->string('display_name', 50)->unique();
            $table->text('description')->nullable();
            $table->string('category',50)->nullable()->default('other');
            $table->string('version',20)->nullable()->default('1.0.0');
            $table->string('author',100)->nullable()->default('Microman');
            $table->string('namespace',150)->nullable();
            $table->string('path',200)->nullable();
            $table->string('icon',50)->nullable()->default('bi-puzzle');
            $table->boolean('show_in_sidebar')->nullable()->default(false);
            $table->integer('sidebar_order')->nullable()->default(999);
            $table->string('menu_title',100)->nullable();
            $table->string('menu_url',200)->nullable();
            $table->text('permissions')->nullable();
            $table->text('tags')->nullable();
            $table->text('screenshots')->nullable();
            $table->string('min_php_version',20)->nullable()->default('7.4');
            $table->string('license',50)->nullable()->default('MIT');
            $table->string('homepage',200)->nullable();
            $table->string('repository',250)->nullable();
            $table->integer('priority')->nullable()->default(0);
            $table->integer('load_order')->nullable()->default(100);
            $table->string('migration_status')->nullable()->default('uninstalled');
            $table->boolean('enabled')->nullable()->default(false);
            $table->boolean('installed')->nullable()->default(false);
            $table->boolean('auto_discovery')->nullable()->default(true);
            $table->text('config')->nullable();
            $table->text('dependencies')->nullable();
            $table->text('requirements')->nullable();
            $table->timestamp('install_date')->nullable();
            $table->timestamps();
            $table->option('ENGINE', 'InnoDB');
            $table->option('CHARSET', 'utf8mb4');
            $table->option('COLLATE', 'utf8mb4_unicode_ci');            
        });
     $this->create('module_categories', function (TableBlueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('display_name', 100);
            $table->text('description')->nullable();
            $table->string('icon', 100)->nullable()->default('fas fa-folder');
            $table->string('color', 20)->nullable()->default('#007bff');
            $table->integer('sort_order')->nullable()->default(0);
            $table->timestamps();
            $table->option('ENGINE', 'InnoDB');
            $table->option('CHARSET', 'utf8mb4');
            $table->option('COLLATE', 'utf8mb4_unicode_ci');
        });
        
    }

    public function down()
    {
        // Foreign key constraints nedeniyle ters sırada sil
   
        $this->drop('module_categories');
        $this->drop('modules');
    }
}