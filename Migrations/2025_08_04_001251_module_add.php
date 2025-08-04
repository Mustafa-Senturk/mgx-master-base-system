<?php

use Mgx\Slimdb\Migration\Migration;
use Mgx\Slimdb\TableBlueprint;

class ModuleAdd extends Migration
{


    public function up()
    {
        // Migration kodunuz buraya
        
        // Module Dependencies Tablosu
        $this->create('module_dependencies', function (TableBlueprint $table) {
            $table->id();
            $table->string('module_name', 100);
            $table->string('depends_on', 100);
            $table->string('minimum_version', 20)->nullable();
            $table->boolean('is_required')->default(true);
             $table->timestamps();
            
            // İndeksler
            $table->unique(['module_name', 'depends_on'], 'unique_dependency');
            $table->index('module_name', 'idx_module_name');
            $table->index('depends_on', 'idx_depends_on');
            
            // Tablo seçenekleri
            $table->option('ENGINE', 'InnoDB');
            $table->option('CHARSET', 'utf8mb4');
            $table->option('COLLATE', 'utf8mb4_unicode_ci');
        });

        // Module Permissions Tablosu
        $this->create('module_permissions', function (TableBlueprint $table) {
            $table->id();
            $table->string('module_name', 100);
            $table->string('permission_name', 100);
            $table->text('permission_description')->nullable();
            $table->timestamps();

            // İndeksler
            $table->unique(['module_name', 'permission_name'], 'unique_module_permission');
            $table->index('module_name', 'idx_module_name');
            
            // Tablo seçenekleri
            $table->option('ENGINE', 'InnoDB');
            $table->option('CHARSET', 'utf8mb4');
            $table->option('COLLATE', 'utf8mb4_unicode_ci');
        });

        // Module Settings Tablosu
        $this->create('module_settings', function (TableBlueprint $table) {
            $table->id();
            $table->string('module_name', 100);
            $table->string('setting_key', 100);
            $table->text('setting_value')->nullable();
            $table->string('setting_type', 20)->default('string');
            $table->boolean('is_public')->default(false);
            $table->timestamps();

            // İndeksler
            $table->unique(['module_name', 'setting_key'], 'unique_module_setting');
            $table->index('module_name', 'idx_module_name');
            $table->index('setting_key', 'idx_setting_key');
            
            // Tablo seçenekleri
            $table->option('ENGINE', 'InnoDB');
            $table->option('CHARSET', 'utf8mb4');
            $table->option('COLLATE', 'utf8mb4_unicode_ci');
        });
    }

    public function down()
    {
        // Foreign key constraints nedeniyle ters sırada sil
        $this->drop('module_settings');
        $this->drop('module_permissions');
        $this->drop('module_dependencies');
        $this->drop('module_categories');
        $this->drop('modules');
    }
}

