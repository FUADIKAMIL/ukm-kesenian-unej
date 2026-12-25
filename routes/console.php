<?php
use Illuminate\Support\Facades\Artisan;
use App\Models\User;

Artisan::command('ukm:editor {email}', function(){
    $email = $this->argument('email');
    $password = $this->secret('Kata sandi baru, minimal 12 karakter');
    validator(compact('email','password'),['email'=>'required|email|unique:users','password'=>'required|string|min:12'])->validate();
    $user = new User(['name'=>'Editor UKM','email'=>$email,'password'=>$password]);
    $user->role='editor';
    $user->save();
    $this->info('Editor dibuat.');
});
Artisan::command('ukm:wordpress-sync', function (\App\Services\WordPressSync $sync) {
    $this->info('Artikel WordPress disinkronkan: ' . $sync->run());
});

require __DIR__.'/youtube.php';

