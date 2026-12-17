<?php

use App\Http\Controllers\AdvisorController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\OntologyController;
use App\Http\Controllers\OrdersController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::post('/acting-as', [HomeController::class, 'actingAs'])->name('acting-as');

Route::get('/menu', [MenuController::class, 'index'])->name('menu');
Route::post('/menu/order', [MenuController::class, 'order'])->name('order');
Route::get('/advisor', [AdvisorController::class, 'index'])->name('advisor');

Route::get('/ontology', [OntologyController::class, 'index'])->name('ontology');
Route::get('/ontology/{name}', [OntologyController::class, 'show'])->name('ontology.show');

Route::get('/orders', [OrdersController::class, 'index'])->name('orders');
Route::get('/manage', [OrdersController::class, 'manage'])->name('manage');
Route::post('/manage/top-up', [OrdersController::class, 'topUp'])->name('manage.top-up');
Route::post('/manage/restock', [OrdersController::class, 'restock'])->name('manage.restock');
Route::post('/manage/reset', [OrdersController::class, 'reset'])->name('manage.reset');
