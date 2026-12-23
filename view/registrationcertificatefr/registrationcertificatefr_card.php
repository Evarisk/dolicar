<?php
/* Copyright (C) 2022-2024 EVARISK <technique@evarisk.com>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * \file    registrationcertificatefr_card.php
 * \ingroup dolicar
 * \brief   Page to create/edit/view registrationcertificatefr
 */

// Load DoliCar environment
if (file_exists('../dolicar.main.inc.php')) {
    require_once __DIR__ . '/../dolicar.main.inc.php';
} elseif (file_exists('../../dolicar.main.inc.php')) {
    require_once __DIR__ . '/../../dolicar.main.inc.php';
} else {
    die('Include of dolicar main fails');
}

// Load Dolibarr libraries
require_once DOL_DOCUMENT_ROOT . '/core/class/html.formcompany.class.php';
require_once DOL_DOCUMENT_ROOT . '/core/class/html.formfile.class.php';
require_once DOL_DOCUMENT_ROOT . '/core/class/html.formprojet.class.php';
require_once DOL_DOCUMENT_ROOT . '/categories/class/categorie.class.php';
require_once DOL_DOCUMENT_ROOT . '/product/class/product.class.php';
require_once DOL_DOCUMENT_ROOT . '/product/stock/class/productlot.class.php';
require_once DOL_DOCUMENT_ROOT . '/core/lib/date.lib.php';
require_once DOL_DOCUMENT_ROOT . '/core/class/html.form.class.php';
require_once DOL_DOCUMENT_ROOT . '/product/class/html.formproduct.class.php';

// Load DoliCar libraries
require_once __DIR__ . '/../../class/registrationcertificatefr.class.php';
require_once __DIR__ . '/../../class/dolicardocuments/livretentretien.class.php';
require_once __DIR__ . '/../../class/dolicardocuments/vehiclelogbookdocument.class.php';
require_once __DIR__ . '/../../lib/dolicar_functions.lib.php';
require_once __DIR__ . '/../../lib/dolicar_registrationcertificatefr.lib.php';
if (isModEnabled('digiquali')) {
    dol_include_once('/digiquali/class/sheet.class.php');
}

// Global variables definitions
global $conf, $db, $hookmanager, $langs, $user;

// Load translation files required by the page
saturne_load_langs(['propal', 'interventions', 'bills']);
if (isModEnabled('digiquali')) {
    $langs->load('digiquali@digiquali');
}

// Get parameters
$id                  = GETPOST('id', 'int');
$ref                 = GETPOST('ref', 'alpha');
$action              = GETPOST('action', 'aZ09');
$subaction           = GETPOST('subaction', 'aZ09');
$cancel              = GETPOST('cancel', 'aZ09');
$contextpage         = GETPOST('contextpage', 'aZ') ? GETPOST('contextpage', 'aZ') : 'registrationcertificatefrcard'; // To manage different context of search
$backtopage          = GETPOST('backtopage', 'alpha');
$backtopageforcancel = GETPOST('backtopageforcancel', 'alpha');
$fromtype            = GETPOST('fromtype', 'alpha');
$fromid              = GETPOSTINT('fromid');

// Initialize technical objects
$object      = new RegistrationCertificateFr($db);
$document    = new LivretEntretien($db);
$category    = new Categorie($db);
$product     = new Product($db);
$productLot  = new Productlot($db);
$extrafields = new ExtraFields($db);

// Initialize view objects
$form = new Form($db);

$hookmanager->initHooks(['registrationcertificatefrcard', 'globalcard']); // Note that conf->hooks_modules contains array

// Fetch optionals attributes and labels
$extrafields->fetch_name_optionals_label($object->table_element);

$search_array_options = $extrafields->getOptionalsFromPost($object->table_element, '', 'search_');

// Initialize array of search criterias
$searchAll = GETPOST('search_all', 'alpha');
$search    = [];
foreach ($object->fields as $key => $val) {
    if (GETPOST('search_' . $key, 'alpha')) {
        $search[$key] = GETPOST('search_' . $key, 'alpha');
    }
}

if (empty($action) && empty($id) && empty($ref)) {
    $action = 'view';
}

// Load object
require_once DOL_DOCUMENT_ROOT . '/core/actions_fetchobject.inc.php'; // Must be included, not include_once

// Security check - Protection if external user
$permissionToRead   = $user->rights->dolicar->registrationcertificatefr->read;
$permissiontoadd    = $user->rights->dolicar->registrationcertificatefr->write;
$permissiontodelete = $user->rights->dolicar->registrationcertificatefr->delete;
saturne_check_access($permissionToRead);

// Build the list of DigiQuali sheets linked to productlot (used in quick-control creator widget)
$digiQualiSheets = [];
if (dolicar_digiquali_feature_enabled('control') && !empty($object->fk_lot) && $object->fk_lot > 0) {
    $digiQualiSheetObj = new Sheet($db);
    $result            = $digiQualiSheetObj->fetchAll('', '', 0, 0, [
        'customsql' => "t.status = " . Sheet::STATUS_LOCKED . " AND t.element_linked LIKE '%\"productlot\"%' AND t.type = 'control'",
    ]);
    if (is_array($result)) {
        $digiQualiSheets = $result;
    }
}

/*
 * Actions
 */

$parameters = [];
$resHook    = $hookmanager->executeHooks('doActions', $parameters, $object, $action); // Note that $action and $object may have been modified by some hooks
if ($resHook < 0) {
    setEventMessages($hookmanager->error, $hookmanager->errors, 'errors');
}

if (empty($resHook)) {
    $error = 0;

    $backurlforlist = dol_buildpath('dolicar/view/registrationcertificatefr/registrationcertificatefr_list.php', 1);

    if (empty($backtopage) || ($cancel && empty($id))) {
        if (empty($backtopage) || ($cancel && strpos($backtopage, '__ID__'))) {
            if (empty($id) && (($action != 'add' && $action != 'create' && $action != 'getRegistrationCertificateData') || $cancel)) {
                $backtopage = $backurlforlist;
            } else {
                $backtopage = dol_buildpath('dolicar/view/registrationcertificatefr/registrationcertificatefr_card.php', 1) . '?id=' . ((!empty($id) && $id > 0) ? $id : '__ID__');
            }
        }
    }

    if ($action == 'getRegistrationCertificateData') {
        require_once __DIR__ . '/../../core/tpl/dolicar_registrationcertificatefr_immatriculation_api_fetch_action.tpl.php';
    }

    if ($action == 'add') {
        $object->warehouseForNewLot = GETPOSTINT('warehouse_id');
        $object->newLotToStock      = GETPOSTINT('new_lot_id');
    }

    // An archived vehicle (sold, out of the fleet) is read-only : reactivate it first
    if ($object->id > 0 && $object->isArchived() && in_array($action, ['edit', 'update', 'update_extras', 'set_societe', 'set_project'], true)) {
        setEventMessages($langs->trans('ArchivedVehicleReadOnly'), [], 'errors');
        $action = '';
    }

    // Actions cancel, add, update, update_extras, confirm_validate, confirm_delete, confirm_deleteline, confirm_clone, confirm_close, confirm_setdraft, confirm_reopen
    require_once DOL_DOCUMENT_ROOT . '/core/actions_addupdatedelete.inc.php';

    // Actions confirm_archive, confirm_unarchive
    require_once dol_buildpath('/saturne/core/tpl/actions/object_workflow_actions.tpl.php');

    // Actions set_thirdparty, set_project
    require_once dol_buildpath('/saturne/core/tpl/actions/banner_actions.tpl.php');

    // Actions builddoc, forcebuilddoc, remove_file
    $upload_dir = '';
    if ($id > 0) {
        $dirOutput = !empty($conf->dolicar->multidir_output[$conf->entity]) ? $conf->dolicar->multidir_output[$conf->entity] : $conf->dolicar->dir_output;

        if ($action === 'remove_file_vlb' && $permissiontodelete) {
            require_once DOL_DOCUMENT_ROOT . '/core/lib/files.lib.php';
            $fileToDelete  = GETPOST('file', 'alpha');
            $file          = $dirOutput . '/vehiclelogbookdocument/' . dol_sanitizeFileName($object->ref) . '/' . $fileToDelete;
            $result        = dol_delete_file($file, 0, 0, 0, $object);
            if ($result > 0) {
                setEventMessages($langs->trans('FileWasRemoved', $fileToDelete), []);
            } else {
                setEventMessages($langs->trans('ErrorFailToDeleteFile', $fileToDelete), [], 'errors');
            }
            $urlToRedirect = preg_replace('/#builddoc$/', '', $_SERVER['REQUEST_URI']);
            $urlToRedirect = preg_replace('/action=remove_file_vlb&?/', '', $urlToRedirect);
            header('Location: ' . $urlToRedirect);
            exit;
        }

        $requestedModel = GETPOST('model', 'alpha');
        // Every model registered under the vehiclelogbookdocument type by modDoliCar::init(): the logbook and the two
        // trip sheets, which write in vehiclelogbookdocument/<ref> too
        if (($action === 'builddoc' || GETPOST('forcebuilddoc')) && preg_match('/vehiclelogbookdocument|vehiclephotossheet|vehiclestatesheet/', $requestedModel)) {
            $document   = new VehicleLogBookDocument($db);
            $upload_dir = $dirOutput . '/vehiclelogbookdocument/' . dol_sanitizeFileName($object->ref);
        } else {
            $upload_dir = $dirOutput . '/livretentretien/' . dol_sanitizeFileName($object->ref);
        }

        $moreParams = [
            'object'           => $object,
            'user'             => $user,
            'zone'             => 'private',
            'specimen'         => 0,
            'tmparray'         => [],
            'hideTemplateName' => 0,
        ];
        require_once dol_buildpath('/saturne/core/tpl/documents/documents_action.tpl.php');
    }
}

/*
 * View
 */

$title   = $langs->trans(ucfirst($object->element));
$helpUrl = 'FR:Module_DoliCar';

$configFields     = array_keys(array_filter($object->fields, static function ($field) {
    return !empty($field['config']);
}));
$configFieldsJson = json_encode(array_map(static function ($f) {
    return 'field_' . $f;
}, $configFields));

saturne_header( 0, '', $title, $helpUrl);

// Part to create
if ($action == 'create') {
    if (empty($permissiontoadd)) {
        accessforbidden($langs->trans('NotEnoughPermissions'), 0);
        exit;
    }

    print load_fiche_titre($langs->trans('New' . ucfirst($object->element)), '', 'object_' . $object->picto);

    print '<form method="POST" action="'.$_SERVER["PHP_SELF"].'" id="getRegistrationCertificateData">';
    print '<input type="hidden" name="action" value="getRegistrationCertificateData">';
    print '<input type="hidden" name="token" value="'. newToken() .'">';
    if (GETPOST('confirm_retry', 'int') == 1) {
        print '<input type="hidden" name="confirm_retry" value="1">';
    }
    print '<table class="border centpercent tableforfieldcreate">';
    print '<tr>';
    print '<td class="titlefieldcreate">';
    print $langs->trans('FindLicencePlateInRepertory');
    print '</td>';
    print '<td class="valuefieldcreate">';
    print '<input class="flat minwidth400 --success" id="registrationNumber" name="registrationNumber" value="'. GETPOST('a_registration_number') .'">';
    print ' <input type="submit" class="wpeo-button button butAction" value="'. $langs->trans('Search') .'">';
    print '</td>';
    print '</tr>';

    // Add VIN search field only if API is apiplaqueimmatriculation.com
    $current_api = getDolGlobalString('DOLICAR_REGISTRATION_CERTIFICATE_API', 'immatriculationapi.com');
    if ($current_api == 'apiplaqueimmatriculation.com') {
        print '<tr>';
        print '<td class="titlefieldcreate">';
        print $langs->trans('FindVINInRepertory');
        print '</td>';
        print '<td class="valuefieldcreate">';
        print '<input class="flat minwidth400 --success" id="vinNumber" name="vinNumber" value="'. GETPOST('vinNumber') .'">';
        print '</td>';
        print '</tr>';
    }

    print '</table>';
    print '</form>';
    print '<hr>';
    print '<br>';

    print '<form method="POST" action="'.$_SERVER["PHP_SELF"].'" id="registrationcertificatefr_form">';
    print '<input type="hidden" name="token" value="'.newToken().'">';
    print '<input type="hidden" name="action" value="add">';
    // Lot created by the plate search, put in stock with the vehicle
    print '<input type="hidden" name="new_lot_id" value="' . GETPOSTINT('new_lot_id') . '">';
    if ($backtopage) {
        print '<input type="hidden" name="backtopage" value="' . $backtopage . '">';
    }
    if ($backtopageforcancel) {
        print '<input type="hidden" name="backtopageforcancel" value="' . $backtopageforcancel . '">';
    }

    print dol_get_fiche_head();

    print '<table class="border centpercent tableforfieldcreate">';

    // Pre-fill fk_product and fk_lot when creating from a product lot
    $fkProductDefault = GETPOSTINT('fk_product');
    $fkLotDefault     = GETPOSTINT('fk_lot');
    if ($fromtype === 'productlot' && $fromid > 0 && $fkLotDefault <= 0) {
        $productLot->fetch($fromid);
        $fkProductDefault = $fkProductDefault > 0 ? $fkProductDefault : (int)$productLot->fk_product;
        $fkLotDefault     = $fromid;
    }

    $object->fields['fk_product']['default']       = $fkProductDefault > 0 ? $fkProductDefault : getDolGlobalInt('DOLICAR_DEFAULT_VEHICLE');
    $object->fields['d1_vehicle_brand']['default'] = get_vehicle_brand($fkProductDefault);

    // Fk_lot
    print'<tr class="field_fk_lot"><td>';
    print $langs->trans('DolicarBatch');
    print '</td><td>';
    $productLotsData = [];
    $productLots     = saturne_fetch_all_object_type('ProductLot', '', '', 0, 0, ['customsql' => 't.fk_product = ' . ($fkProductDefault > 0 ? $fkProductDefault : 0)]);
    if (is_array($productLots) && !empty($productLots)) {
        foreach ($productLots as $productLotSingle) {
            $productLotsData[$productLotSingle->id] = $productLotSingle->batch;
        }
    }
    print img_picto('', 'lot', 'class="pictofixedwidth"') . $form::selectarray('fk_lot', $productLotsData, $fkLotDefault, $langs->transnoentities('SelectProductLots'), '', '', '', '', '', '','', 'maxwidth500 widthcentpercentminusx');
    print '<a class="butActionNew" href="' . DOL_URL_ROOT . '/product/stock/productlot_card.php?action=create' . (GETPOSTISSET('fk_product') && GETPOST('fk_product') > 0 ? '&fk_product=' . GETPOST('fk_product') : '') . '&backtopage=' . urlencode($_SERVER['PHP_SELF'] . '?action=create') . '"><span class="fa fa-plus-circle valignmiddle paddingleft" title="' . $langs->trans('AddProductLot') . '"></span></a>';
    print '</td></tr>';

    // Common attributes
    require_once DOL_DOCUMENT_ROOT . '/core/tpl/commonfields_add.tpl.php';

    // Warehouse
    print '<tr class="field_warehouse_id">';
    print '<td class="titlefieldcreate">';
    print $langs->trans('WarehouseForThisVehicle');
    print '</td>';
    print '<td class="valuefieldcreate">';
    $formproduct = new FormProduct($db);
    print img_picto('', 'stock', 'class="pictofixedwidth"') . $formproduct->selectWarehouses(GETPOSTINT('warehouse_id') > 0 ? GETPOSTINT('warehouse_id') : getDolGlobalInt('DOLICAR_DEFAULT_WAREHOUSE_ID'), 'warehouse_id', '', 1, 0, 0, '', 0, 0, [], 'minwidth300');
    print '</td>';
    print '</tr>';

    // Other attributes
    require_once DOL_DOCUMENT_ROOT . '/core/tpl/extrafields_add.tpl.php';

    print '</table>';

    print dol_get_fiche_end();

    print $form->buttonsSaveCancel('Create');

    print '</form>'; ?>

    <script>
        const $createTable = $('.tableforfieldcreate');
        const $rowToMove   = $createTable.find('.field_fk_lot');
        const $targetRow   = $createTable.find('.field_fk_product');

        $targetRow.after($rowToMove);

        const registrationCertificateCreateConfigFields = <?= $configFieldsJson ?>;
        let $registrationCertificateCreateFirstRow      = null;
        let $registrationCertificateCreateGroupRows     = $();

        $.each(registrationCertificateCreateConfigFields, function (index, fieldClass) {
            const $row = $createTable.find('tr.' + fieldClass);
            if ($row.length > 0) {
                $registrationCertificateCreateGroupRows = $registrationCertificateCreateGroupRows.add($row);
                if ($registrationCertificateCreateFirstRow === null) {
                    $registrationCertificateCreateFirstRow = $row;
                }
            }
        });

        if ($registrationCertificateCreateGroupRows.length > 0) {
            $registrationCertificateCreateGroupRows.hide();

            const $createGroupHeader = $('<tr class="registration-certificate-group-header"><td colspan="2"><i class="fas fa-chevron-right registration-certificate-group-icon"></i><?= dol_escape_htmltag($langs->trans('RegistrationCertificateData')) ?></td></tr>');
            $registrationCertificateCreateFirstRow.before($createGroupHeader);

            $createTable.on('click', '.registration-certificate-group-header', function () {
                $registrationCertificateCreateGroupRows.toggle();
                $(this).find('.registration-certificate-group-icon').toggleClass('fa-chevron-down fa-chevron-right');
            });
        }
    </script>
    <?php
}

// Part to edit record
if (($id || $ref) && $action == 'edit') {
    print load_fiche_titre($langs->trans('Modify' . ucfirst($object->element)), '', 'object_' . $object->picto);

    print '<form method="POST" action="' . $_SERVER['PHP_SELF'] . '" id="registrationcertificatefr_form">';
    print '<input type="hidden" name="token" value="' . newToken() . '">';
    print '<input type="hidden" name="action" value="update">';
    print '<input type="hidden" name="id" value="' . $object->id . '">';
    if ($backtopage) {
        print '<input type="hidden" name="backtopage" value="' . $backtopage . '">';
    }
    if ($backtopageforcancel) {
        print '<input type="hidden" name="backtopageforcancel" value="' . $backtopageforcancel . '">';
    }

    print dol_get_fiche_head();

    print '<table class="border centpercent tableforfieldedit">';

    // Fk_lot
    print'<tr class="field_fk_lot"><td>';
    print $langs->trans('DolicarBatch');
    print '</td><td>';
    // Lots of the product picked in the form (AJAX reload after a product change), else of the product of the carte grise
    $fkProductForLots = GETPOSTINT('fk_product') > 0 ? GETPOSTINT('fk_product') : (int) $object->fk_product;
    $productLotsData  = [];
    $productLots      = saturne_fetch_all_object_type('ProductLot', '', '', 0, 0, ['customsql' => 't.fk_product = ' . $fkProductForLots]);
    if (is_array($productLots) && !empty($productLots)) {
        foreach ($productLots as $productLotSingle) {
            $productLotsData[$productLotSingle->id] = $productLotSingle->batch;
        }
    }
    // The attached lot stays offered while the product is unchanged, even if it belongs to another product: missing
    // from the list, it would be posted as -1 and saving the form would detach it from the carte grise
    if ($fkProductForLots == (int) $object->fk_product && $object->fk_lot > 0 && !isset($productLotsData[$object->fk_lot]) && $productLot->fetch($object->fk_lot) > 0) {
        $productLotsData[$productLot->id] = $productLot->batch;
    }
    print img_picto('', 'lot', 'class="pictofixedwidth"') . $form::selectarray('fk_lot', $productLotsData, GETPOSTINT('fk_lot') > 0 ? GETPOSTINT('fk_lot') : $object->fk_lot, $langs->transnoentities('SelectProductLots'), '', '', '', '', '', '','', 'maxwidth500 widthcentpercentminusx');
    // Back to this edit form once the lot is created, not to the creation of another carte grise
    print '<a class="butActionNew" href="' . DOL_URL_ROOT . '/product/stock/productlot_card.php?action=create' . ($fkProductForLots > 0 ? '&fk_product=' . $fkProductForLots : '') . '&backtopage=' . urlencode($_SERVER['PHP_SELF'] . '?id=' . $object->id . '&action=edit') . '"><span class="fa fa-plus-circle valignmiddle paddingleft" title="' . $langs->trans('AddProductLot') . '"></span></a>';
    print '</td></tr>';

    // Common attributes
    require_once DOL_DOCUMENT_ROOT . '/core/tpl/commonfields_edit.tpl.php';

    // Other attributes
    require_once DOL_DOCUMENT_ROOT . '/core/tpl/extrafields_edit.tpl.php';

    print '</table>';

    print dol_get_fiche_end();

    // Fill fields from a carte grise JSON file — advanced panel, collapsed by default.
    // Import is done client-side: it only fills the edit form, the user reviews then saves.
    print '<div class="dolicar-json-import-panel">';
    print '<div class="qc-section-header collapsible collapsed">';
    print '<div class="qc-section-title">';
    print '<i class="fas fa-file-code"></i>';
    print $langs->trans('FillFromCarteGriseJson');
    print '</div>';
    print '<i class="fas fa-chevron-down qc-chevron"></i>';
    print '</div>';

    print '<div class="qc-section-body collapsed">';
    print '<div class="dolicar-json-import"';
    print ' data-error-invalid="' . dol_escape_htmltag($langs->trans('ErrorInvalidCarteGriseJson')) . '"';
    print ' data-confirm-plate="' . dol_escape_htmltag($langs->trans('ConfirmJsonPlateMismatch')) . '"';
    print ' data-fields-filled="' . dol_escape_htmltag($langs->trans('FieldsFilledFromJson')) . '">';
    print '<label class="qc-dropzone qc-dropzone--compact" for="dolicar-json-file-edit">';
    print '<input type="file" id="dolicar-json-file-edit" accept=".json,application/json">';
    print '<i class="fas fa-file-upload qc-dropzone-icon"></i>';
    print '<div class="qc-dropzone-meta">';
    print '<div class="qc-dropzone-text">' . $langs->trans('DropJsonFileHere') . '</div>';
    print '<div class="qc-dropzone-hint">' . $langs->trans('FillFromCarteGriseJsonHelp') . '</div>';
    print '<div class="qc-dropzone-file"><i class="fas fa-file-code"></i> <span class="qc-dropzone-filename"></span></div>';
    print '</div>';
    print '</label>';
    print '<button type="button" class="qc-btn qc-btn-primary dolicar-json-apply" disabled>';
    print '<i class="fas fa-file-import"></i> ' . $langs->trans('ImportJson');
    print '</button>';
    print '</div>'; // .dolicar-json-import
    print '</div>'; // .qc-section-body

    print '</div>'; // .dolicar-json-import-panel

    print $form->buttonsSaveCancel();

    print '</form>';
    ?>

    <script>
        const $editTable     = $('.tableforfieldedit');
        const $editRowToMove = $editTable.find('.field_fk_lot');
        const $editTargetRow = $editTable.find('.field_fk_product');

        $editTargetRow.after($editRowToMove);

        const registrationCertificateEditConfigFields = <?= $configFieldsJson ?>;
        let $registrationCertificateEditFirstRow      = null;
        let $registrationCertificateEditGroupRows     = $();

        $.each(registrationCertificateEditConfigFields, function (index, fieldClass) {
            const $row = $editTable.find('tr.' + fieldClass);
            if ($row.length > 0) {
                $registrationCertificateEditGroupRows = $registrationCertificateEditGroupRows.add($row);
                if ($registrationCertificateEditFirstRow === null) {
                    $registrationCertificateEditFirstRow = $row;
                }
            }
        });

        if ($registrationCertificateEditGroupRows.length > 0) {
            $registrationCertificateEditGroupRows.hide();

            const $editGroupHeader = $('<tr class="registration-certificate-group-header"><td colspan="2"><i class="fas fa-chevron-right registration-certificate-group-icon"></i><?= dol_escape_htmltag($langs->trans('RegistrationCertificateData')) ?></td></tr>');
            $registrationCertificateEditFirstRow.before($editGroupHeader);

            $editTable.on('click', '.registration-certificate-group-header', function () {
                $registrationCertificateEditGroupRows.toggle();
                $(this).find('.registration-certificate-group-icon').toggleClass('fa-chevron-down fa-chevron-right');
            });
        }
    </script>
    <?php
}

// Part to show record
if ($object->id > 0 && (empty($action) || ($action != 'edit' && $action != 'create'))) {
    saturne_get_fiche_head($object, 'card', $title);
    saturne_banner_tab($object);

    $formConfirm = '';

    // Confirmation to delete
    if ($action == 'delete') {
        $formConfirm .= $form->formconfirm($_SERVER['PHP_SELF'] . '?id=' . $object->id, $langs->trans('Delete'), $langs->trans('ConfirmDeleteObject'), 'confirm_delete', '', 0, 1);
    }

    // Confirmation to archive (vehicle sold, out of the fleet)
    if ($action == 'archive' && !$object->isArchived()) {
        $formConfirm .= $form->formconfirm($_SERVER['PHP_SELF'] . '?id=' . $object->id, $langs->trans('ArchiveVehicle'), $langs->trans('ConfirmArchiveVehicle', $object->a_registration_number), 'confirm_archive', '', 'yes', 1);
    }

    // Call Hook formConfirm
    $parameters = ['formConfirm' => $formConfirm];
    $resHook    = $hookmanager->executeHooks('formConfirm', $parameters, $object, $action); // Note that $action and $object may have been modified by hook
    if (empty($resHook)) {
        $formConfirm .= $hookmanager->resPrint;
    } elseif ($resHook > 0) {
        $formConfirm = $hookmanager->resPrint;
    }

    // Print form confirm
    print $formConfirm;

    print '<div class="fichecenter">';
    print '<div class="fichehalfleft">';
    print '<table class="border centpercent tableforfield">';

    unset($object->fields['fk_soc']);     // Hide field already shown in banner
    unset($object->fields['fk_project']); // Hide field already shown in banner

    // Common attributes
    require_once DOL_DOCUMENT_ROOT . '/core/tpl/commonfields_view.tpl.php';

    // Current mileage, read from the vehicle history (trips, maintenance, invoices)
    $currentMileage = dolicar_get_vehicle_current_mileage((int) $object->fk_lot);
    print '<tr class="field_current_mileage"><td class="titlefieldmiddle">' . $langs->trans('CurrentMileage') . '</td>';
    print '<td class="valuefield">' . ($currentMileage > 0 ? price($currentMileage, 0, '', 1, 0) . ' ' . $langs->trans('km') : '') . '</td></tr>';

    // Other attributes. Fields from hook formObjectOptions and Extrafields
    require_once DOL_DOCUMENT_ROOT . '/core/tpl/extrafields_view.tpl.php';

    print '</table>';
    print '</div>';

    // Warranties carried by the customer and supplier invoices linked to the vehicle history (issue #475)
    if (isModEnabled('facture') || isModEnabled('supplier_invoice') || isModEnabled('fournisseur')) {
        print '<div class="fichehalfright">';
        require_once __DIR__ . '/../../core/tpl/registrationcertificatefr_warranties.tpl.php';
        print '</div>';
    }

    print '</div>';

    ?>

    <script>
        const $registrationCertificateTable = $('.tableforfield');

        if ($registrationCertificateTable.length > 0) {
            const registrationCertificateConfigFields = <?= $configFieldsJson ?>;
            let $registrationCertificateFirstRow      = null;
            let $registrationCertificateGroupRows     = $();

            $.each(registrationCertificateConfigFields, function (index, fieldClass) {
                const $row = $registrationCertificateTable.find('tr.' + fieldClass);
                if ($row.length > 0) {
                    $registrationCertificateGroupRows = $registrationCertificateGroupRows.add($row);
                    if ($registrationCertificateFirstRow === null) {
                        $registrationCertificateFirstRow = $row;
                    }
                }
            });

            if ($registrationCertificateGroupRows.length > 0) {
                $registrationCertificateGroupRows.addClass('registration-certificate-field').hide();

                const $groupHeader = $('<tr class="registration-certificate-group-header"><td colspan="2"><i class="fas fa-chevron-right registration-certificate-group-icon"></i><?= dol_escape_htmltag($langs->trans('RegistrationCertificateData')) ?></td></tr>');
                $registrationCertificateFirstRow.before($groupHeader);

                $registrationCertificateTable.on('click', '.registration-certificate-group-header', function () {
                    $registrationCertificateGroupRows.toggle();
                    $(this).find('.registration-certificate-group-icon').toggleClass('fa-chevron-down fa-chevron-right');
                });
            }
        }

    </script>
    <?php

    if (isModEnabled('digiquali') && !$object->isArchived() && !empty($object->fk_lot) && $object->fk_lot > 0 && !empty($digiQualiSheets)) {
        $controlCardUrl = dol_buildpath('/digiquali/view/control/control_card.php', 1);
        $backToPage     = dol_buildpath('/digiquali/view/control/control_card.php', 1) . '?id=__ID__';
        $logoUrl        = dol_buildpath('/digiquali/img/digiquali_color.svg', 1);

        $sheetsForJs = [];
        foreach ($digiQualiSheets as $digiQualiSheet) {
            $sheetsForJs[] = ['id' => (int) $digiQualiSheet->id, 'text' => $digiQualiSheet->label];
        }

        print '<div id="dolicar-quick-control-widget" data-sheets="' . dol_escape_htmltag(json_encode($sheetsForJs)) . '">';
        print '<div class="dolicar-control-inline-creator">';
        print '<img src="' . dol_escape_htmltag($logoUrl) . '" alt="DigiQuali" class="dolicar-control-logo">';
        print '<span class="dolicar-control-separator">|</span>';
        print '<select id="dolicar_quick_control_sheet" class="dolicar-control-model-select">';
        print '</select>';
        print ajax_combobox('dolicar_quick_control_sheet', [], 0, 0, 'resolve', '-1', 'dolicar-control-model-select');
        print '<button type="button" class="dolicar-control-add-btn button-disable" disabled title="' . dol_escape_htmltag($langs->transnoentities('NewControl')) . '">';
        print '<i class="fas fa-plus-circle"></i>';
        print '</button>';
        print '</div>';
        print '</div>';

        print '<form id="dolicar-quick-control-form" method="POST" action="' . dol_escape_htmltag($controlCardUrl) . '" style="display:none">';
        print '<input type="hidden" name="token" value="' . newToken() . '">';
        print '<input type="hidden" name="action" value="add">';
        print '<input type="hidden" name="label" value="">';
        print '<input type="hidden" name="fk_user_controller" value="' . (int) $user->id . '">';
        print '<input type="hidden" name="fk_productlot" value="' . (int) $object->fk_lot . '">';
        print '<input type="hidden" name="fk_sheet" value="">';
        print '<input type="hidden" name="backtopage" value="' . dol_escape_htmltag($backToPage) . '">';
        print '</form>';
    }

    print '<div class="clearboth"></div>';

    print dol_get_fiche_end();

    // Buttons for actions
    if ($action != 'presend') {
        print '<div class="tabsAction">';
        $parameters = [];
        $resHook    = $hookmanager->executeHooks('addMoreActionsButtons', $parameters, $object, $action); // Note that $action and $object may have been modified by hook
        if ($resHook < 0) {
            setEventMessages($hookmanager->error, $hookmanager->errors, 'errors');
        }

        if (empty($resHook)) {
            if (!$object->isArchived()) {
                $displayButton = $conf->browser->layout == 'classic' ? '<i class="fas fa-edit pictofixedwidth"></i>' . $langs->trans('Modify') : '<i class="fas fa-edit fa-2x"></i>';
                print dolGetButtonAction($displayButton, '', 'default', $_SERVER['PHP_SELF'] . '?id=' . $object->id . '&action=edit&token=' . newToken(), '', $permissiontoadd);
            }

            if (isModEnabled('propal')) {
                $displayButton = $conf->browser->layout == 'classic' ? '<i class="fas fa-file-signature pictofixedwidth"></i>' . $langs->trans('NewPropal') : '<i class="fas fa-file-signature fa-2x"></i>';
                print dolGetButtonAction($displayButton, '', 'default', dol_buildpath('comm/propal/card.php?action=create&socid=' . $object->fk_soc . '&options_registrationcertificatefr=' . $object->id, 3), '', $permissiontoadd);
            }

            if (isModEnabled('facture')) {
                $displayButton = $conf->browser->layout == 'classic' ? '<i class="fas fa-file-invoice-dollar"></i>' . ' ' . $langs->trans('NewInvoice') : '<i class="fas fa-file-invoice-dollar fa-2x"></i>';
                print dolGetButtonAction($displayButton, '', 'default', dol_buildpath('compta/facture/card.php?action=create&socid=' . $object->fk_soc . '&options_registrationcertificatefr=' . $object->id, 3), '', $permissiontoadd);
            }

            if (isModEnabled('fichinter')) {
                $displayButton = $conf->browser->layout == 'classic' ? '<i class="fas fa-ambulance"></i>' . ' ' . $langs->trans('NewIntervention') : '<i class="fas fa-ambulance fa-2x"></i>';
                print dolGetButtonAction($displayButton, '', 'default', dol_buildpath('fichinter/card.php?action=create&socid=' . $object->fk_soc, 3), '', $permissiontoadd);
            }

            // Archive a sold vehicle : its history stays, it leaves the lists and the public logbook
            if ($object->isArchived()) {
                $displayButton = $conf->browser->layout == 'classic' ? '<i class="fas fa-box-open pictofixedwidth"></i>' . $langs->trans('ReactivateVehicle') : '<i class="fas fa-box-open fa-2x"></i>';
                print dolGetButtonAction($displayButton, '', 'default', $_SERVER['PHP_SELF'] . '?id=' . $object->id . '&action=confirm_unarchive&token=' . newToken(), '', $permissiontoadd);
            } elseif ((int) $object->status === RegistrationCertificateFr::STATUS_VALIDATED) {
                $displayButton = $conf->browser->layout == 'classic' ? '<i class="fas fa-archive pictofixedwidth"></i>' . $langs->trans('ArchiveVehicle') : '<i class="fas fa-archive fa-2x"></i>';
                print dolGetButtonAction($displayButton, '', 'default', $_SERVER['PHP_SELF'] . '?id=' . $object->id . '&action=archive&token=' . newToken(), '', $permissiontoadd);
            }

            $displayButton = $conf->browser->layout == 'classic' ? '<i class="fas fa-trash pictofixedwidth"></i>' . $langs->trans('Delete') : '<i class="fas fa-trash fa-2x"></i>';
            print dolGetButtonAction($displayButton, '', 'delete', $_SERVER['PHP_SELF'] . '?id=' . $object->id . '&action=delete&token=' . newToken(), '', $permissiontodelete);
        }
        print '</div>';
    }

    // Linked objects section
    require_once __DIR__ . '/../../core/tpl/registrationcertificatefr_linked_objects.tpl.php';

    // Documents and actions section
    if ($action != 'presend') {
        $dirOutput   = !empty($conf->dolicar->multidir_output[$conf->entity]) ? $conf->dolicar->multidir_output[$conf->entity] : $conf->dolicar->dir_output;
        $urlSource   = $_SERVER['PHP_SELF'] . '?id=' . $object->id;

        $dirFilesLe  = 'livretentretien/' . dol_sanitizeFileName($object->ref);
        $fileDirLe   = $dirOutput . '/' . $dirFilesLe;
        $dirFilesVlb = 'vehiclelogbookdocument/' . dol_sanitizeFileName($object->ref);
        $fileDirVlb  = $dirOutput . '/' . $dirFilesVlb;

        print '<div class="fichecenter">';

        print '<div class="fichehalfleft">';
        print saturne_show_documents('dolicar:Livretentretien', $dirFilesLe, $fileDirLe, $urlSource, $permissiontoadd, $permissiontodelete, getDolGlobalString('DOLICAR_LIVRETENTRETIEN_DEFAULT_MODEL'), 1, 0, 0, 0, 0, '', '', $langs->defaultlang, '', $object);
        print saturne_show_documents('dolicar:VehicleLogBookDocument', $dirFilesVlb, $fileDirVlb, $urlSource, $permissiontoadd, $permissiontodelete, getDolGlobalString('DOLICAR_VEHICLELOGBOOKDOCUMENT_DEFAULT_MODEL'), 1, 0, 0, 0, 0, '', '', $langs->defaultlang, '', $object, 0, 'remove_file_vlb');
        print '</div>';

        print '<div class="fichehalfright">';
        require_once __DIR__ . '/../../core/tpl/registrationcertificatefr_actioncom.tpl.php';
        print '</div>';

        print '</div>';
    }
}

// End of page
llxFooter();
$db->close();
