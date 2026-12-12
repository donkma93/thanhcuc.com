<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Bảng riêng của mô-đun "Thi thử tiếng Đức B1" (tiền tố b1_), không đụng bảng nào của web. */
return new class extends Migration
{
    public function up()
    {
        Schema::create('b1_users', function (Blueprint $t) {
            $t->id();
            $t->string('name', 100);
            // sha1(tên viết thường): tên phải duy nhất, và "Thanh" khác "Thành" dù MySQL so chữ không phân biệt dấu
            $t->char('name_key', 40)->unique();
            $t->string('class_name', 60)->default('');
            $t->string('role', 10);
            $t->string('pin');
            $t->date('exam_date')->nullable();
            $t->boolean('active')->default(true);
            $t->dateTime('created_at');
        });

        Schema::create('b1_attempts', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id')->index();
            $t->string('exam_id', 20);
            $t->string('status', 10)->default('doing')->index(); // doing | submitted | graded
            $t->dateTime('started_at');
            $t->dateTime('submitted_at')->nullable();
            $t->mediumText('answers');
            $t->mediumText('writing');
            $t->mediumText('block_times');
            $t->mediumText('score')->nullable();
            $t->mediumText('writing_grade')->nullable();
            $t->dateTime('graded_at')->nullable();
            $t->string('retake', 20)->nullable();   // null = lần đầu
            $t->string('ai_note')->nullable();      // lỗi khi AI chấm
            $t->dateTime('ai_started_at')->nullable(); // khoá để không chấm trùng
        });

        Schema::create('b1_practice', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id')->index();
            $t->string('exam_id', 20);
            $t->string('part_id', 8);
            $t->text('answers');
            $t->unsignedSmallInteger('correct');
            $t->unsignedSmallInteger('total');
            $t->dateTime('created_at');
        });

        Schema::create('b1_review', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id');
            $t->string('exam_id', 20);
            $t->string('part_id', 8);
            $t->unsignedSmallInteger('item_n');
            $t->unsignedSmallInteger('streak')->default(0);
            $t->boolean('retired')->default(false);
            $t->unsignedInteger('wrong_count')->default(1);
            $t->dateTime('updated_at');
            $t->unique(['user_id', 'exam_id', 'item_n']);
        });

        Schema::create('b1_diagnostic', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id')->index();
            $t->string('exam_id', 20);
            $t->text('result');
            $t->dateTime('created_at');
        });

        Schema::create('b1_vocab', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id');
            $t->string('word', 120);
            $t->char('word_key', 40);
            $t->string('meaning', 300)->default('');
            $t->string('context', 300)->default('');
            $t->string('exam_id', 20)->default('');
            $t->string('part_id', 8)->default('');
            $t->dateTime('created_at');
            $t->unique(['user_id', 'word_key']);
        });

        Schema::create('b1_reports', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id')->index();
            $t->string('exam_id', 20);
            $t->string('part_id', 8);
            $t->unsignedSmallInteger('item_n')->nullable();
            $t->text('message');
            $t->string('status', 10)->default('open'); // open | fixed | rejected
            $t->dateTime('created_at');
            $t->dateTime('resolved_at')->nullable();
            $t->string('resolved_by', 100)->nullable();
        });

        Schema::create('b1_writing_practice', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id')->index();
            $t->string('task_id', 40);
            $t->mediumText('text');
            $t->mediumText('grade')->nullable();
            $t->unsignedSmallInteger('points')->nullable();
            $t->string('error')->nullable();
            $t->dateTime('created_at');
        });

        Schema::create('b1_login_fail', function (Blueprint $t) {
            $t->id();
            $t->char('key', 40);
            $t->unsignedInteger('at');
            $t->index(['key', 'at']);
        });
    }

    public function down()
    {
        foreach (['login_fail', 'writing_practice', 'reports', 'vocab', 'diagnostic', 'review', 'practice', 'attempts', 'users'] as $t) {
            Schema::dropIfExists('b1_' . $t);
        }
    }
};
