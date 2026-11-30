<?php

use App\Http\Controllers\Admin\ApprovalAdminController;
use App\Http\Controllers\Admin\BatchAdminController;
use App\Http\Controllers\Admin\CardErrataAdminController;
use App\Http\Controllers\Admin\ErrataAdminController;
use App\Http\Controllers\Admin\FaqAdminController;
use App\Http\Controllers\Admin\IndexAdminController;
use App\Http\Controllers\Admin\NavigationItemAdminController;
use App\Http\Controllers\Admin\PageAdminController;
use App\Http\Controllers\Admin\PageOrderController;
use App\Http\Controllers\Admin\RoleAdminController;
use App\Http\Controllers\Admin\SchemeAdminController;
use App\Http\Controllers\Admin\SeasonAdminController;
use App\Http\Controllers\Admin\SeasonPageAdminController;
use App\Http\Controllers\Admin\SectionAdminController;
use App\Http\Controllers\Admin\StrategyAdminController;
use App\Http\Controllers\Admin\UserAdminController;

Route::prefix('admin')->middleware(['auth', 'verified'])->name('admin.')->group(function () {
    Route::controller(UserAdminController::class)->prefix('users')->name('users.')->group(function () {
        Route::get('/', 'index')->name('index')->middleware(['permission:view_user']);
        Route::get('/create', 'create')->name('create')->middleware(['permission:add_user']);
        Route::get('/edit/{user}', 'edit')->name('edit')->middleware(['permission:edit_user']);
        Route::post('/store', 'store')->name('store')->middleware(['permission:add_user']);
        Route::post('/update/{user}', 'update')->name('update')->middleware(['permission:edit_user']);
        Route::post('/delete/{user}', 'delete')->name('delete')->middleware(['permission:delete_user']);
    });

    Route::controller(RoleAdminController::class)->prefix('roles')->name('roles.')->group(function () {
        Route::get('/', 'index')->name('index')->middleware(['permission:view_role']);
        Route::get('/create', 'create')->name('create')->middleware(['permission:add_role']);
        Route::get('/edit/{role}', 'edit')->name('edit')->middleware(['permission:edit_role']);
        Route::post('/store', 'store')->name('store')->middleware(['permission:add_role']);
        Route::post('/update/{role}', 'update')->name('update')->middleware(['permission:edit_role']);
        Route::post('/delete/{role}', 'delete')->name('delete')->middleware(['permission:delete_role']);
    });

    Route::controller(BatchAdminController::class)->prefix('batches')->name('batches.')->group(function () {
        Route::get('/', 'index')->name('index')->middleware(['permission:view_batch']);
        Route::get('/create', 'create')->name('create')->middleware(['permission:add_batch']);
        Route::post('/preview', 'preview')->name('preview')->middleware(['permission:view_batch']);
        Route::get('/edit/{batch}', 'edit')->name('edit')->middleware(['permission:edit_batch']);
        Route::post('/store', 'store')->name('store')->middleware(['permission:add_batch']);
        Route::post('/update/{batch}', 'update')->name('update')->middleware(['permission:edit_batch']);
        Route::post('/delete/{batch}', 'delete')->name('delete')->middleware(['permission:delete_batch']);
        Route::post('/publish/{batch}', 'publish')->name('publish')->middleware(['permission:publish_batch']);
    });

    Route::controller(IndexAdminController::class)->prefix('indices')->name('indices.')->group(function () {
        Route::get('/', 'index')->name('index')->middleware(['permission:view_index']);
        Route::get('/view/{index}', 'view')->name('view')->middleware(['permission:view_index']);
        Route::post('/preview', 'preview')->name('preview')->middleware(['permission:view_index']);
        Route::get('/create', 'create')->name('create')->middleware(['permission:add_index']);
        Route::get('/list', 'list')->name('list')->middleware(['permission:view_index|add_index|edit_index']);
        Route::get('/edit/{index}', 'edit')->name('edit')->middleware(['permission:edit_index']);
        Route::post('/store', 'store')->name('store')->middleware(['permission:add_index', 'direct.actions:index']);
        Route::post('/update/{index}', 'update')->name('update')->middleware(['permission:edit_index', 'direct.actions:index']);
        Route::post('/delete/{index}', 'delete')->name('delete')->middleware(['permission:delete_index']);
        Route::post('/publish/{index}', 'publish')->name('publish')->middleware(['permission:publish_index']);
        Route::post('/bulk-approve', 'bulkApprove')->name('bulk-approve')->middleware(['permission:approve_index']);
        Route::post('/bulk-publish', 'bulkPublish')->name('bulk-publish')->middleware(['permission:publish_index']);
        Route::post('/bulk-delete', 'bulkDelete')->name('bulk-delete')->middleware(['permission:delete_index']);
    });

    Route::controller(SectionAdminController::class)->prefix('sections')->name('sections.')->group(function () {
        Route::get('/', 'index')->name('index')->middleware(['permission:view_section']);
        Route::get('/view/{section}', 'view')->name('view')->middleware(['permission:view_section']);
        Route::post('/preview', 'preview')->name('preview')->middleware(['permission:view_section']);
        Route::get('/list', 'list')->name('list')->middleware(['permission:view_section|add_section|edit_section']);
        Route::get('/create', 'create')->name('create')->middleware(['permission:add_section']);
        Route::get('/edit/{section}', 'edit')->name('edit')->middleware(['permission:edit_section']);
        Route::post('/store', 'store')->name('store')->middleware(['permission:add_section', 'direct.actions:section']);
        Route::post('/update/{section}', 'update')->name('update')->middleware(['permission:edit_section', 'direct.actions:section']);
        Route::post('/delete/{section}', 'delete')->name('delete')->middleware(['permission:delete_section']);
        Route::post('/publish/{section}', 'publish')->name('publish')->middleware(['permission:publish_section']);
        Route::post('/bulk-approve', 'bulkApprove')->name('bulk-approve')->middleware(['permission:approve_section']);
        Route::post('/bulk-publish', 'bulkPublish')->name('bulk-publish')->middleware(['permission:publish_section']);
        Route::post('/bulk-delete', 'bulkDelete')->name('bulk-delete')->middleware(['permission:delete_section']);
    });

    Route::controller(PageAdminController::class)->prefix('pages')->name('pages.')->group(function () {
        Route::get('/', 'index')->name('index')->middleware(['permission:view_page']);
        Route::get('/view/{page}', 'view')->name('view')->middleware(['permission:view_page']);
        Route::post('/preview', 'preview')->name('preview')->middleware(['permission:view_page']);
        Route::get('/list', 'list')->name('list')->middleware(['permission:view_page|add_page|edit_page']);
        Route::get('/create', 'create')->name('create')->middleware(['permission:add_page']);
        Route::get('/edit/{page}', 'edit')->name('edit')->middleware(['permission:edit_page']);
        Route::post('/store', 'store')->name('store')->middleware(['permission:add_page', 'direct.actions:page']);
        Route::post('/update/{page}', 'update')->name('update')->middleware(['permission:edit_page', 'direct.actions:page']);
        Route::post('/delete/{page}', 'delete')->name('delete')->middleware(['permission:delete_page']);
        Route::post('/publish/{page}', 'publish')->name('publish')->middleware(['permission:publish_page']);
        Route::post('/bulk-approve', 'bulkApprove')->name('bulk-approve')->middleware(['permission:approve_page']);
        Route::post('/bulk-publish', 'bulkPublish')->name('bulk-publish')->middleware(['permission:publish_page']);
        Route::post('/bulk-delete', 'bulkDelete')->name('bulk-delete')->middleware(['permission:delete_page']);
        Route::prefix('order')->name('order.')->group(function () {
            Route::get('/', [PageOrderController::class, 'index'])->name('index');
            Route::post('/update', [PageOrderController::class, 'update'])->name('update');
        });
    });

    Route::controller(SeasonAdminController::class)->prefix('seasons')->name('seasons.')->group(function () {
        Route::get('/', 'index')->name('index')->middleware(['permission:view_season']);
        Route::get('/view/{season}', 'view')->name('view')->middleware(['permission:view_season']);
        Route::post('/preview', 'preview')->name('preview')->middleware(['permission:view_season']);
        Route::get('/list', 'list')->name('list')->middleware(['permission:view_season|add_season|edit_season']);
        Route::get('/create', 'create')->name('create')->middleware(['permission:add_season']);
        Route::get('/edit/{season}', 'edit')->name('edit')->middleware(['permission:edit_season']);
        Route::post('/store', 'store')->name('store')->middleware(['permission:add_season', 'direct.actions:season']);
        Route::post('/update/{season}', 'update')->name('update')->middleware(['permission:edit_season', 'direct.actions:season']);
        Route::post('/delete/{season}', 'delete')->name('delete')->middleware(['permission:delete_season']);
        Route::post('/publish/{season}', 'publish')->name('publish')->middleware(['permission:publish_season']);
        Route::post('/bulk-approve', 'bulkApprove')->name('bulk-approve')->middleware(['permission:approve_season']);
        Route::post('/bulk-publish', 'bulkPublish')->name('bulk-publish')->middleware(['permission:publish_season']);
        Route::post('/bulk-delete', 'bulkDelete')->name('bulk-delete')->middleware(['permission:delete_season']);
    });

    Route::controller(SchemeAdminController::class)->prefix('schemes')->name('schemes.')->group(function () {
        Route::get('/', 'index')->name('index')->middleware(['permission:view_scheme']);
        Route::get('/view/{scheme}', 'view')->name('view')->middleware(['permission:view_scheme']);
        Route::post('/preview', 'preview')->name('preview')->middleware(['permission:view_scheme']);
        Route::get('/list', 'list')->name('list')->middleware(['permission:view_scheme|add_scheme|edit_scheme']);
        Route::get('/create', 'create')->name('create')->middleware(['permission:add_scheme']);
        Route::get('/edit/{scheme}', 'edit')->name('edit')->middleware(['permission:edit_scheme']);
        Route::post('/store', 'store')->name('store')->middleware(['permission:add_scheme', 'direct.actions:scheme']);
        Route::post('/update/{scheme}', 'update')->name('update')->middleware(['permission:edit_scheme', 'direct.actions:scheme']);
        Route::post('/delete/{scheme}', 'delete')->name('delete')->middleware(['permission:delete_scheme']);
        Route::post('/publish/{scheme}', 'publish')->name('publish')->middleware(['permission:publish_scheme']);
        Route::post('/bulk-approve', 'bulkApprove')->name('bulk-approve')->middleware(['permission:approve_scheme']);
        Route::post('/bulk-publish', 'bulkPublish')->name('bulk-publish')->middleware(['permission:publish_scheme']);
        Route::post('/bulk-delete', 'bulkDelete')->name('bulk-delete')->middleware(['permission:delete_scheme']);
    });

    Route::controller(SeasonPageAdminController::class)->prefix('season-pages')->name('season-pages.')->group(function () {
        Route::get('/', 'index')->name('index')->middleware(['permission:view_season_page']);
        Route::get('/view/{seasonPage}', 'view')->name('view')->middleware(['permission:view_season_page']);
        Route::post('/preview', 'preview')->name('preview')->middleware(['permission:view_season_page']);
        Route::get('/list', 'list')->name('list')->middleware(['permission:view_season_page|add_season_page|edit_season_page']);
        Route::get('/create', 'create')->name('create')->middleware(['permission:add_season_page']);
        Route::get('/edit/{seasonPage}', 'edit')->name('edit')->middleware(['permission:edit_season_page']);
        Route::post('/store', 'store')->name('store')->middleware(['permission:add_season_page', 'direct.actions:season_page']);
        Route::post('/update/{seasonPage}', 'update')->name('update')->middleware(['permission:edit_season_page', 'direct.actions:season_page']);
        Route::post('/delete/{seasonPage}', 'delete')->name('delete')->middleware(['permission:delete_season_page']);
        Route::post('/publish/{seasonPage}', 'publish')->name('publish')->middleware(['permission:publish_season_page']);
        Route::post('/bulk-approve', 'bulkApprove')->name('bulk-approve')->middleware(['permission:approve_season_page']);
        Route::post('/bulk-publish', 'bulkPublish')->name('bulk-publish')->middleware(['permission:publish_season_page']);
        Route::post('/bulk-delete', 'bulkDelete')->name('bulk-delete')->middleware(['permission:delete_season_page']);
    });

    Route::controller(StrategyAdminController::class)->prefix('strategies')->name('strategies.')->group(function () {
        Route::get('/', 'index')->name('index')->middleware(['permission:view_strategy']);
        Route::get('/view/{strategy}', 'view')->name('view')->middleware(['permission:view_strategy']);
        Route::post('/preview', 'preview')->name('preview')->middleware(['permission:view_strategy']);
        Route::get('/list', 'list')->name('list')->middleware(['permission:view_strategy|add_strategy|edit_strategy']);
        Route::get('/create', 'create')->name('create')->middleware(['permission:add_strategy']);
        Route::get('/edit/{strategy}', 'edit')->name('edit')->middleware(['permission:edit_strategy']);
        Route::post('/store', 'store')->name('store')->middleware(['permission:add_strategy', 'direct.actions:strategy']);
        Route::post('/update/{strategy}', 'update')->name('update')->middleware(['permission:edit_strategy', 'direct.actions:strategy']);
        Route::post('/delete/{strategy}', 'delete')->name('delete')->middleware(['permission:delete_strategy']);
        Route::post('/publish/{strategy}', 'publish')->name('publish')->middleware(['permission:publish_strategy']);
        Route::post('/bulk-approve', 'bulkApprove')->name('bulk-approve')->middleware(['permission:approve_strategy']);
        Route::post('/bulk-publish', 'bulkPublish')->name('bulk-publish')->middleware(['permission:publish_strategy']);
        Route::post('/bulk-delete', 'bulkDelete')->name('bulk-delete')->middleware(['permission:delete_strategy']);
    });

    Route::controller(FaqAdminController::class)->prefix('faqs')->name('faqs.')->group(function () {
        Route::get('/', 'index')->name('index')->middleware(['permission:view_faq']);
        Route::get('/view/{faq}', 'view')->name('view')->middleware(['permission:view_faq']);
        Route::post('/preview', 'preview')->name('preview')->middleware(['permission:view_faq']);
        Route::get('/list', 'list')->name('list')->middleware(['permission:view_faq|add_faq|edit_faq']);
        Route::get('/create', 'create')->name('create')->middleware(['permission:add_faq']);
        Route::get('/edit/{faq}', 'edit')->name('edit')->middleware(['permission:edit_faq']);
        Route::post('/store', 'store')->name('store')->middleware(['permission:add_faq', 'direct.actions:faq']);
        Route::post('/update/{faq}', 'update')->name('update')->middleware(['permission:edit_faq', 'direct.actions:faq']);
        Route::post('/delete/{faq}', 'delete')->name('delete')->middleware(['permission:delete_faq']);
        Route::post('/publish/{faq}', 'publish')->name('publish')->middleware(['permission:publish_faq']);
        Route::post('/bulk-approve', 'bulkApprove')->name('bulk-approve')->middleware(['permission:approve_faq']);
        Route::post('/bulk-publish', 'bulkPublish')->name('bulk-publish')->middleware(['permission:publish_faq']);
        Route::post('/bulk-delete', 'bulkDelete')->name('bulk-delete')->middleware(['permission:delete_faq']);
    });

    Route::controller(ErrataAdminController::class)->prefix('errata')->name('errata.')->group(function () {
        Route::get('/', 'index')->name('index')->middleware(['permission:view_errata']);
        Route::get('/view/{errata}', 'view')->name('view')->middleware(['permission:view_errata']);
        Route::post('/preview', 'preview')->name('preview')->middleware(['permission:view_errata']);
        Route::get('/list', 'list')->name('list')->middleware(['permission:view_errata|add_errata|edit_errata']);
        Route::get('/create', 'create')->name('create')->middleware(['permission:add_errata']);
        Route::get('/edit/{errata}', 'edit')->name('edit')->middleware(['permission:edit_errata']);
        Route::post('/store', 'store')->name('store')->middleware(['permission:add_errata', 'direct.actions:errata']);
        Route::post('/update/{errata}', 'update')->name('update')->middleware(['permission:edit_errata', 'direct.actions:errata']);
        Route::post('/delete/{errata}', 'delete')->name('delete')->middleware(['permission:delete_errata']);
        Route::post('/publish/{errata}', 'publish')->name('publish')->middleware(['permission:publish_errata']);
        Route::post('/bulk-approve', 'bulkApprove')->name('bulk-approve')->middleware(['permission:approve_errata']);
        Route::post('/bulk-publish', 'bulkPublish')->name('bulk-publish')->middleware(['permission:publish_errata']);
        Route::post('/bulk-delete', 'bulkDelete')->name('bulk-delete')->middleware(['permission:delete_errata']);
    });

    Route::controller(CardErrataAdminController::class)->prefix('card-errata')->name('card-errata.')->group(function () {
        Route::get('/', 'index')->name('index')->middleware(['permission:view_card_errata']);
        Route::get('/view/{cardErrata}', 'view')->name('view')->middleware(['permission:view_card_errata']);
        Route::post('/preview', 'preview')->name('preview')->middleware(['permission:view_card_errata']);
        Route::get('/list', 'list')->name('list')->middleware(['permission:view_card_errata|add_card_errata|edit_card_errata']);
        Route::get('/create', 'create')->name('create')->middleware(['permission:add_card_errata']);
        Route::get('/edit/{cardErrata}', 'edit')->name('edit')->middleware(['permission:edit_card_errata']);
        Route::post('/store', 'store')->name('store')->middleware(['permission:add_card_errata', 'direct.actions:card_errata']);
        Route::post('/update/{cardErrata}', 'update')->name('update')->middleware(['permission:edit_card_errata', 'direct.actions:card_errata']);
        Route::post('/delete/{cardErrata}', 'delete')->name('delete')->middleware(['permission:delete_card_errata']);
        Route::post('/publish/{cardErrata}', 'publish')->name('publish')->middleware(['permission:publish_card_errata']);
        Route::post('/bulk-approve', 'bulkApprove')->name('bulk-approve')->middleware(['permission:approve_card_errata']);
        Route::post('/bulk-publish', 'bulkPublish')->name('bulk-publish')->middleware(['permission:publish_card_errata']);
        Route::post('/bulk-delete', 'bulkDelete')->name('bulk-delete')->middleware(['permission:delete_card_errata']);
    });

    Route::controller(NavigationItemAdminController::class)
        ->prefix('navigation')->name('navigation.')->group(function () {
            Route::get('/', 'index')->name('index')->middleware(['permission:view_navigation_item']);
            Route::get('/create', 'create')->name('create')->middleware(['permission:add_navigation_item']);
            Route::get('/edit/{navigationItem}', 'edit')->name('edit')->middleware(['permission:edit_navigation_item']);
            Route::post('/store', 'store')->name('store')->middleware(['permission:add_navigation_item']);
            Route::post('/update/{navigationItem}', 'update')->name('update')->middleware(['permission:edit_navigation_item']);
            Route::post('/delete/{navigationItem}', 'delete')->name('delete')->middleware(['permission:delete_navigation_item']);
        });

    Route::controller(ApprovalAdminController::class)->prefix('approvals')->name('approvals.')->group(function () {
        // Per-type authorization happens in the controller; here we only require *some* relevant permission
        // (editors need the queue too, to see change requests on their own submissions).
        $any = 'permission:'.implode('|', collect(['approve', 'publish', 'add', 'edit'])
            ->flatMap(fn ($action) => collect(['batch', 'index', 'section', 'page', 'season', 'scheme', 'strategy', 'season_page', 'faq', 'errata', 'card_errata'])->map(fn ($m) => "{$action}_{$m}"))
            ->all());

        Route::get('/', 'index')->name('index')->middleware([$any]);
        Route::get('/show/{approval}', 'show')->name('show')->middleware([$any]);
        Route::post('/update/{approval}', 'update')->name('update')->middleware([$any]);
        Route::post('/publish', 'publish')->name('publish')->middleware([$any]);
        Route::post('/notifications/read', 'markNotificationsRead')->name('notifications.read');
    });

});
