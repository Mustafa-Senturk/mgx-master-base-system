<?php

use Mgx\Slimdb\Migration\Migration;
use Mgx\Slimdb\TableBlueprint;

class Users extends Migration
{
    public function up()
    {
      
        $this->create('users', function (TableBlueprint $table) {
            $table->id();
            $table->string('username', 50)->unique();
            $table->string('email')->unique();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('avatar')->nullable();
            $table->string('bio')->nullable();
            $table->string('role')->default('user');
            $table->boolean('is_active')->default(false);
            $table->boolean('is_admin')->default(false);
            $table->boolean('is_verified')->default(false);
            $table->string('website')->nullable();
            $table->string('password', 60);
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        $this->drop('users');
    }
}