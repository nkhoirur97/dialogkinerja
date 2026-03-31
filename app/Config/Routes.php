<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->get('/', 'Auth::index');
$routes->get('auth/login', 'Auth::index');
$routes->post('auth/login', 'Auth::login');
$routes->get('auth/logout', 'Auth::logout');
$routes->add('import_pegawai', 'Import_pegawai::index');
$routes->add('daftar-pegawai', 'Pegawai::index');
$routes->add('unor', 'Unor::index');
$routes->add('unor/export_excel', 'Unor::export_excel');
$routes->add('import_unor', 'Import_unor::index');
$routes->add('import_unor/process', 'Import_unor::process');
// Dialog Kinerja
$routes->add('dialog_kinerja', 'Dialog_kinerja::index');
$routes->add('dialog_kinerja/pilih/(:any)', 'Dialog_kinerja::pilih/$1');
$routes->add('dialog_kinerja/template/(:any)/(:num)', 'Dialog_kinerja::template/$1/$2');
$routes->add('dialog_kinerja/save/(:any)/(:num)', 'Dialog_kinerja::save/$1/$2');
$routes->add('dashboard', 'Dashboard::index');
$routes->add('dashboard/klaim_pimpinan', 'Dashboard::klaim_pimpinan');
$routes->add('dashboard/batalkan_klaim', 'Dashboard::batalkan_klaim');
$routes->add('dashboard/action', 'Dashboard::user_asn_actions');
$routes->add('admin_group', 'Admin_group::index');
$routes->add('admin_group/create', 'Admin_group::create');
$routes->add('admin_group/save', 'Admin_group::save');
$routes->add('admin_group/edit/(:num)', 'Admin_group::edit/$1');
$routes->add('admin_group/delete/(:num)', 'Admin_group::delete/$1');
