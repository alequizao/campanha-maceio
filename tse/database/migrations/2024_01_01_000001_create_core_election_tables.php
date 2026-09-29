<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCoreElectionTables extends Migration
{
    public function up(): void
    {
        Schema::create('elections', function (Blueprint $t) {
            $t->id();
            $t->unsignedSmallInteger('year');
            $t->string('tse_code', 16)->unique();          // ex: "619"
            $t->string('name', 120);
            $t->enum('type', ['ordinaria','suplementar','plebiscito','referendo'])->default('ordinaria');
            $t->boolean('is_active')->default(true);
            $t->timestamp('starts_at')->nullable();
            $t->timestamp('ends_at')->nullable();
            $t->timestamps();
            $t->index(['year','is_active']);
        });

        Schema::create('election_rounds', function (Blueprint $t) {
            $t->id();
            $t->foreignId('election_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('round_number'); // 1 ou 2
            $t->date('round_date')->nullable();
            $t->string('tse_code', 16)->nullable();
            $t->boolean('is_finished')->default(false);
            $t->timestamps();
            $t->unique(['election_id','round_number']);
        });

        Schema::create('states', function (Blueprint $t) {
            $t->id();
            $t->string('uf', 2)->unique();
            $t->string('name', 60);
            $t->string('region', 20)->nullable();
            $t->string('tse_code', 8)->nullable();
            $t->timestamps();
        });

        Schema::create('cities', function (Blueprint $t) {
            $t->id();
            $t->foreignId('state_id')->constrained()->cascadeOnDelete();
            $t->string('tse_code', 16);                    // código do município no TSE
            $t->string('ibge_code', 16)->nullable();
            $t->string('name', 120);
            $t->boolean('is_capital')->default(false);
            $t->timestamps();
            $t->unique(['state_id','tse_code']);
            $t->index('name');
        });

        Schema::create('zones', function (Blueprint $t) {
            $t->id();
            $t->foreignId('city_id')->constrained()->cascadeOnDelete();
            $t->string('number', 8);
            $t->timestamps();
            $t->unique(['city_id','number']);
        });

        Schema::create('polling_places', function (Blueprint $t) {
            $t->id();
            $t->foreignId('zone_id')->constrained()->cascadeOnDelete();
            $t->string('code', 16);
            $t->string('name', 200)->nullable();
            $t->string('address', 255)->nullable();
            $t->decimal('latitude', 10, 7)->nullable();
            $t->decimal('longitude', 10, 7)->nullable();
            $t->timestamps();
            $t->unique(['zone_id','code']);
        });

        Schema::create('sections', function (Blueprint $t) {
            $t->id();
            $t->foreignId('zone_id')->constrained()->cascadeOnDelete();
            $t->foreignId('polling_place_id')->nullable()->constrained()->nullOnDelete();
            $t->string('number', 8);
            $t->unsignedInteger('eligible_voters')->default(0);
            $t->timestamps();
            $t->unique(['zone_id','number']);
        });

        Schema::create('ballot_boxes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('section_id')->constrained()->cascadeOnDelete();
            $t->string('serial', 32)->nullable();
            $t->string('hash', 128)->nullable();
            $t->timestamp('transmitted_at')->nullable();
            $t->timestamps();
            $t->index('serial');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ballot_boxes');
        Schema::dropIfExists('sections');
        Schema::dropIfExists('polling_places');
        Schema::dropIfExists('zones');
        Schema::dropIfExists('cities');
        Schema::dropIfExists('states');
        Schema::dropIfExists('election_rounds');
        Schema::dropIfExists('elections');
    }
}
