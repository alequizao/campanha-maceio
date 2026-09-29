<?php

use Illuminate\Support\Facades\Route;

Route::view('/',                          'pages.home')->name('home');
Route::view('/dashboard',                 'pages.dashboard')->name('dashboard');
Route::view('/estados',                   'pages.states')->name('states');
Route::view('/estado/{uf}',               'pages.state')->name('state');
Route::view('/municipio/{id}',            'pages.city')->name('city');
Route::view('/candidato/{id}',            'pages.candidate')->name('candidate');
Route::view('/partido/{id}',              'pages.party')->name('party');
Route::view('/auditoria',                 'pages.audit')->name('audit');
Route::view('/analytics',                 'pages.analytics')->name('analytics');
