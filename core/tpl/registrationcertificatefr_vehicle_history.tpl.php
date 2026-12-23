<?php
/* Copyright (C) 2025 EVARISK <technique@evarisk.com>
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
 * \file    core/tpl/registrationcertificatefr_vehicle_history.tpl.php
 * \ingroup dolicar
 * \brief   Template for vehicle history events driven by ActionComm categories
 */

/**
 * The following vars must be defined:
 * Global   : $conf, $db, $form, $langs
 * Variable : $object (RegistrationCertificateFr), $permissiontoadd, $action
 *            $iconMap           (array label => FA class)
 *            $catById           (array id => Categorie)
 *            $catLabels         (array id => ['label' => string, 'data-html' => string])
 *            $eventsList        (array of ActionComm)
 *            $evtCatById        (array evtId => Categorie)
 *            $linkedElementIds  (array type => [id => id] of the documents already attached to an event)
 *            $eventUploadSubDir (string, temp media dir of the event being created)
 */

require_once DOL_DOCUMENT_ROOT . '/user/class/user.class.php';
require_once DOL_DOCUMENT_ROOT . '/compta/facture/class/facture.class.php';
require_once DOL_DOCUMENT_ROOT . '/comm/propal/class/propal.class.php';
require_once DOL_DOCUMENT_ROOT . '/expensereport/class/expensereport.class.php';
require_once DOL_DOCUMENT_ROOT . '/fourn/class/fournisseur.commande.class.php';
require_once DOL_DOCUMENT_ROOT . '/fourn/class/fournisseur.facture.class.php';
dol_include_once('/digiquali/class/control.class.php');
dol_include_once('/saturne/lib/medias.lib.php');
require_once __DIR__ . '/../../lib/dolicar_functions.lib.php';
require_once __DIR__ . '/../../lib/dolicar_registrationcertificatefr.lib.php';

if (empty($object->fk_lot) || $object->fk_lot <= 0) {
    return;
}

$out = '';

// === Add event form ===
if (!empty($permissiontoadd)) {
    $out .= load_fiche_titre($langs->transnoentities('AddVehicleEvent'), '', 'dolicar_color@dolicar');

    $out .= '<form method="POST" action="' . dol_escape_htmltag($_SERVER['PHP_SELF']) . '?id=' . $object->id . '">';
    $out .= '<input type="hidden" name="token" value="' . newToken() . '">';
    $out .= '<input type="hidden" name="action" value="add_vehicle_event">';

    $out .= '<table class="border centpercent tableforfield">';

    $out .= '<tr>';
    $out .= '<td class="titlefield">' . $langs->transnoentities('VehicleEventType') . '</td>';
    $out .= '<td>' . Form::selectarray('event_category_id', $catLabels, GETPOSTINT('event_category_id'), 1, 0, 0, '', 0, 0, 0, '', 'minwidth200') . '</td>';
    $out .= '</tr>';

    $out .= '<tr>';
    $out .= '<td class="fieldrequired">' . $langs->transnoentities('Date') . '</td>';
    $out .= '<td>' . $form->selectDate(dol_now(), 'event_date', 0, 0, 0, '', 1, 1) . '</td>';
    $out .= '</tr>';

    $out .= '<tr>';
    $out .= '<td>' . $langs->transnoentities('Mileage') . '</td>';
    $out .= '<td><input type="number" name="event_mileage" class="flat minwidth100" value="' . (GETPOSTINT('event_mileage') ?: '') . '" min="0"> km</td>';
    $out .= '</tr>';

    $out .= '<tr>';
    $out .= '<td>' . $langs->transnoentities('Note') . '</td>';
    $out .= '<td><textarea name="event_note" class="flat minwidth400" rows="2">' . dol_escape_htmltag(GETPOST('event_note', 'restricthtml')) . '</textarea></td>';
    $out .= '</tr>';

    // Photos and files are uploaded right away to a temp dir, they move next to the event once it is saved (issue #475)
    $out .= '<tr>';
    $out .= '<td>' . $langs->transnoentities('PhotosAndFiles') . '</td>';
    $out .= '<td><div class="dolicar-event-media-row">' . saturne_render_media_block('dolicar', $eventUploadSubDir, 'event_', '', ['show_photo' => true, 'show_file' => true, 'show_audio' => false]) . '</div></td>';
    $out .= '</tr>';

    foreach (dolicar_get_vehicle_event_linkable_types() as $typeKey => $linkableType) {
        if (!dolicar_vehicle_event_type_enabled($linkableType['const'])) {
            continue;
        }

        $typePicto = !empty($linkableType['picto'])
            ? img_picto('', $linkableType['picto'], 'class="pictofixedwidth"')
            : '<i class="fas ' . $linkableType['pictofa'] . ' pictofixedwidth"></i>';

        // Leave out the documents already attached to an event of this vehicle (issue #426)
        $selectArg = $linkableType['selectarg'];
        if (!empty($linkedElementIds[$typeKey])) {
            $selectArg .= ':0:(t.rowid:notin:' . implode(',', $linkedElementIds[$typeKey]) . ')';
        }

        $out .= '<tr>';
        $out .= '<td>' . $typePicto . $langs->transnoentities($linkableType['label']) . '</td>';
        $out .= '<td>' . $form->selectForForms($selectArg, $linkableType['field'], GETPOSTINT($linkableType['field']), 1, '', '', 'minwidth300') . '</td>';
        $out .= '</tr>';

        // Expense report: pick specific lines instead of the whole report (issue #452)
        if ($typeKey === 'expensereport') {
            $out .= '<tr id="dolicar-er-lines-row" style="display:none;">';
            $out .= '<td>' . $langs->transnoentities('DoliCarExpenseReportLines') . '</td>';
            $out .= '<td><div id="dolicar-er-lines" class="dolicar-er-lines" data-url="' . dol_escape_htmltag($_SERVER['PHP_SELF'] . '?id=' . $object->id . '&token=' . newToken()) . '"></div></td>';
            $out .= '</tr>';
        }
    }

    $out .= '</table>';

    $out .= '<div class="tabsAction">';
    $out .= '<input type="submit" class="butAction" value="' . $langs->transnoentities('Save') . '">';
    $out .= '</div>';

    $out .= '</form>';
}

// === Event history list ===
$out .= load_fiche_titre($langs->transnoentities('VehicleHistory'), '', 'dolicar_color@dolicar');
$out .= '<table class="noborder centpercent">';
$out .= '<tr class="liste_titre">';
$out .= '<td>' . $langs->transnoentities('VehicleEventType') . '</td>';
$out .= '<td class="center">' . $langs->transnoentities('Date') . '</td>';
$out .= '<td class="center">' . $langs->transnoentities('Mileage') . '</td>';
$out .= '<td>' . $langs->transnoentities('Note') . '</td>';
$out .= '<td class="center">' . $langs->transnoentities('UserAuthor') . '</td>';
$out .= '<td>' . $langs->transnoentities('LinkedDocuments') . '</td>';
$out .= '<td class="center">' . $langs->transnoentities('PhotosAndFiles') . '</td>';
$out .= '</tr>';

if (!empty($eventsList)) {
    foreach ($eventsList as $evt) {
        $evt->fetch_optionals();

        $ownerUser = new User($db);
        $ownerUser->fetch($evt->userownerid);

        $evtCat  = $evtCatById[(int) $evt->id] ?? null;
        $label   = $evtCat ? dol_escape_htmltag($evtCat->label) : dol_escape_htmltag($evt->label);
        $color   = $evtCat ? '#' . ltrim($evtCat->color, '#') : '#888888';
        $icon    = $evtCat ? ($iconMap[$evtCat->label] ?? 'fa-circle') : 'fa-circle';
        $km      = (int) ($evt->array_options['options_starting_mileage'] ?? 0);
        $userStr = $ownerUser->getNomUrl(1);

        // A trip holds a mileage at each end, any other event only the one it was recorded at
        $isTrip    = !empty($evt->code) && strpos($evt->code, '_ADD_PUBLIC_VEHICLE_LOG_BOOK') !== false;
        $kmArrival = (int) ($evt->array_options['options_arrival_mileage'] ?? 0);
        $editingKm = ($action == 'edit_mileage' && GETPOSTINT('event_id') === (int) $evt->id);
        // The colour of the category is data: it goes in a custom property, the look in the stylesheet
        $badge   = '<span class="dolicar-event-type" style="--dolicar-event-color:' . $color . ';"><i class="fas ' . $icon . '"></i> ' . $label . '</span>';

        $evt->fetchObjectLinked(null, null, null, null, 'OR', 1, 'sourcetype', 0);
        $linkedHtml = '';
        foreach (($evt->linkedObjectsIds['facture'] ?? []) as $facId) {
            $tmpFac = new Facture($db);
            if ($tmpFac->fetch($facId) > 0) {
                $linkedHtml .= '<div class="inline-block">';
                $linkedHtml .= $tmpFac->getNomUrl(1);
                $linkedHtml .= dolicar_vehicle_event_doc_preview_link($tmpFac, 'facture', $conf->facture->dir_output);
                $linkedHtml .= ' &mdash; <strong>' . price($tmpFac->total_ttc) . ' ' . $conf->currency . '</strong>';
                if (!empty($tmpFac->note_public)) {
                    $linkedHtml .= ' &mdash; <span class="opacitymedium">' . dolicar_vehicle_event_note_excerpt($tmpFac->note_public) . '</span>';
                }
                if (!empty($tmpFac->note_private)) {
                    $linkedHtml .= ' &mdash; <span class="opacitymedium">' . dolicar_vehicle_event_note_excerpt($tmpFac->note_private) . '</span>';
                }
                $linkedHtml .= '</div><br>';
            }
        }
        foreach (($evt->linkedObjectsIds['propal'] ?? []) as $propalId) {
            $tmpPropal = new Propal($db);
            if ($tmpPropal->fetch($propalId) > 0) {
                $linkedHtml .= '<div class="inline-block">';
                $linkedHtml .= $tmpPropal->getNomUrl(1);
                $linkedHtml .= dolicar_vehicle_event_doc_preview_link($tmpPropal, 'propal', $conf->propal->dir_output);
                $linkedHtml .= ' &mdash; <strong>' . price($tmpPropal->total_ttc) . ' ' . $conf->currency . '</strong>';
                if (!empty($tmpPropal->note_public)) {
                    $linkedHtml .= ' &mdash; <span class="opacitymedium">' . dolicar_vehicle_event_note_excerpt($tmpPropal->note_public) . '</span>';
                }
                if (!empty($tmpPropal->note_private)) {
                    $linkedHtml .= ' &mdash; <span class="opacitymedium">' . dolicar_vehicle_event_note_excerpt($tmpPropal->note_private) . '</span>';
                }
                $linkedHtml .= '</div><br>';
            }
        }
        foreach (($evt->linkedObjectsIds['expensereport'] ?? []) as $expenseReportId) {
            $tmpExpenseReport = new ExpenseReport($db);
            if ($tmpExpenseReport->fetch($expenseReportId) > 0) {
                $linkedHtml .= '<div class="inline-block">';
                $linkedHtml .= $tmpExpenseReport->getNomUrl(1);
                $linkedHtml .= dolicar_vehicle_event_doc_preview_link($tmpExpenseReport, 'expensereport', $conf->expensereport->dir_output);
                $linkedHtml .= ' &mdash; <strong>' . price($tmpExpenseReport->total_ttc) . ' ' . $conf->currency . '</strong>';
                if (!empty($tmpExpenseReport->note_public)) {
                    $linkedHtml .= ' &mdash; <span class="opacitymedium">' . dolicar_vehicle_event_note_excerpt($tmpExpenseReport->note_public) . '</span>';
                }
                if (!empty($tmpExpenseReport->note_private)) {
                    $linkedHtml .= ' &mdash; <span class="opacitymedium">' . dolicar_vehicle_event_note_excerpt($tmpExpenseReport->note_private) . '</span>';
                }
                $linkedHtml .= '</div><br>';
            }
        }
        foreach (($evt->linkedObjectsIds['order_supplier'] ?? []) as $supplierOrderId) {
            $tmpSupplierOrder = new CommandeFournisseur($db);
            if ($tmpSupplierOrder->fetch($supplierOrderId) > 0) {
                $linkedHtml .= '<div class="inline-block">';
                $linkedHtml .= $tmpSupplierOrder->getNomUrl(1);
                $linkedHtml .= dolicar_vehicle_event_doc_preview_link($tmpSupplierOrder, 'commande_fournisseur', $conf->fournisseur->commande->dir_output);
                $linkedHtml .= ' &mdash; <strong>' . price($tmpSupplierOrder->total_ttc) . ' ' . $conf->currency . '</strong>';
                if (!empty($tmpSupplierOrder->note_public)) {
                    $linkedHtml .= ' &mdash; <span class="opacitymedium">' . dolicar_vehicle_event_note_excerpt($tmpSupplierOrder->note_public) . '</span>';
                }
                if (!empty($tmpSupplierOrder->note_private)) {
                    $linkedHtml .= ' &mdash; <span class="opacitymedium">' . dolicar_vehicle_event_note_excerpt($tmpSupplierOrder->note_private) . '</span>';
                }
                $linkedHtml .= '</div><br>';
            }
        }
        foreach (($evt->linkedObjectsIds['invoice_supplier'] ?? []) as $supplierInvoiceId) {
            $tmpSupplierInvoice = new FactureFournisseur($db);
            if ($tmpSupplierInvoice->fetch($supplierInvoiceId) > 0) {
                $linkedHtml .= '<div class="inline-block">';
                $linkedHtml .= $tmpSupplierInvoice->getNomUrl(1);
                $linkedHtml .= dolicar_vehicle_event_doc_preview_link($tmpSupplierInvoice, 'facture_fournisseur', $conf->fournisseur->facture->dir_output);
                $linkedHtml .= ' &mdash; <strong>' . price($tmpSupplierInvoice->total_ttc) . ' ' . $conf->currency . '</strong>';
                if (!empty($tmpSupplierInvoice->note_public)) {
                    $linkedHtml .= ' &mdash; <span class="opacitymedium">' . dolicar_vehicle_event_note_excerpt($tmpSupplierInvoice->note_public) . '</span>';
                }
                if (!empty($tmpSupplierInvoice->note_private)) {
                    $linkedHtml .= ' &mdash; <span class="opacitymedium">' . dolicar_vehicle_event_note_excerpt($tmpSupplierInvoice->note_private) . '</span>';
                }
                $linkedHtml .= '</div><br>';
            }
        }
        foreach ((dolicar_digiquali_feature_enabled('control') ? ($evt->linkedObjectsIds['control'] ?? []) : []) as $controlId) {
            $tmpControl = new Control($db);
            if ($tmpControl->fetch($controlId) > 0) {
                $linkedHtml .= '<div class="inline-block">';
                $linkedHtml .= $tmpControl->getNomUrl(1);
                $linkedHtml .= dolicar_vehicle_event_doc_preview_link($tmpControl, 'digiquali', $conf->digiquali->dir_output);
                $linkedHtml .= ' &mdash; ' . $tmpControl->getLibVerdict(4);
                if (!empty($tmpControl->note_public)) {
                    $linkedHtml .= ' &mdash; <span class="opacitymedium">' . dolicar_vehicle_event_note_excerpt($tmpControl->note_public) . '</span>';
                }
                $linkedHtml .= '</div><br>';
            }
        }

        // Expense report lines selected for this event (issue #452)
        // 'expensereportline' is not a registered element, so fetchObjectLinked() drops it — read the links directly
        $erLineIds  = [];
        $sqlErLines = 'SELECT fk_source FROM ' . MAIN_DB_PREFIX . "element_element WHERE fk_target = " . (int) $evt->id . " AND targettype = 'action' AND sourcetype = 'expensereportline'";
        $resErLines = $db->query($sqlErLines);
        if ($resErLines) {
            while ($oErLine = $db->fetch_object($resErLines)) {
                $erLineIds[] = (int) $oErLine->fk_source;
            }
            $db->free($resErLines);
        }
        if (!empty($erLineIds)) {
            require_once DOL_DOCUMENT_ROOT . '/expensereport/class/expensereportline.class.php';
            foreach ($erLineIds as $erLineId) {
                $erLine = new ExpenseReportLine($db);
                if ($erLine->fetch($erLineId) <= 0) {
                    continue;
                }
                $parentEr = new ExpenseReport($db);
                $parentEr->fetch($erLine->fk_expensereport);
                $typeLabel    = ($langs->transnoentities($erLine->type_fees_code) != $erLine->type_fees_code) ? $langs->transnoentities($erLine->type_fees_code) : ($erLine->type_fees_libelle ?: '');
                $projectLabel = $erLine->projet_title ?: $erLine->projet_ref;

                $lineParts = [];
                if (!empty($typeLabel)) {
                    $lineParts[] = dol_escape_htmltag($typeLabel);
                }
                if (!empty($projectLabel)) {
                    $lineParts[] = dol_escape_htmltag($projectLabel);
                }
                if (!empty($erLine->comments)) {
                    $lineParts[] = '<span class="opacitymedium">' . dolicar_vehicle_event_note_excerpt($erLine->comments) . '</span>';
                }

                $linkedHtml .= '<div class="inline-block">';
                if ($parentEr->id > 0) {
                    $linkedHtml .= $parentEr->getNomUrl(1);
                    if (!empty($lineParts)) {
                        $linkedHtml .= ' &mdash; ';
                    }
                }
                $linkedHtml .= implode(' &middot; ', $lineParts);
                $linkedHtml .= ' &mdash; <strong>' . price($erLine->total_ttc) . ' ' . $conf->currency . '</strong>';
                $linkedHtml .= '</div><br>';
            }
        }

        $out .= '<tr class="oddeven">';
        $out .= '<td class="nowrap">' . $badge . '</td>';
        $out .= '<td class="center nowraponall">' . dol_print_date($evt->datep, 'day') . '</td>';
        // Mileage cell: read only, or the correction form once its pencil has been clicked
        if ($editingKm && !empty($permissiontoadd)) {
            $out .= '<td class="center">';
            $out .= '<form method="POST" action="' . dol_escape_htmltag($_SERVER['PHP_SELF'] . '?id=' . $object->id) . '">';
            $out .= '<input type="hidden" name="token" value="' . newToken() . '">';
            $out .= '<input type="hidden" name="action" value="save_mileage">';
            $out .= '<input type="hidden" name="mileage_event_id" value="' . (int) $evt->id . '">';
            $out .= '<div class="nowraponall">' . $langs->transnoentities($isTrip ? 'StartingMileage' : 'Mileage') . '<br>';
            $out .= '<input type="number" name="mileage_starting_mileage" class="maxwidth100" value="' . ($km > 0 ? $km : '') . '" min="0"> km</div>';
            if ($isTrip) {
                $out .= '<div class="nowraponall">' . $langs->transnoentities('ArrivalMileage') . '<br>';
                $out .= '<input type="number" name="mileage_arrival_mileage" class="maxwidth100" value="' . ($kmArrival > 0 ? $kmArrival : '') . '" min="0"> km</div>';
            }
            // Required: a corrected mileage without a reason leaves the next reader guessing
            $out .= '<div>' . $langs->transnoentities('MileageCorrectionReason') . ' <span class="fieldrequired">*</span><br>';
            $out .= '<textarea name="mileage_reason" class="maxwidth150" rows="2" required></textarea></div>';
            $out .= '<input type="submit" class="button small" value="' . dol_escape_htmltag($langs->transnoentities('Save')) . '">';
            $out .= ' <a class="button button-cancel small" href="' . dol_escape_htmltag($_SERVER['PHP_SELF'] . '?id=' . $object->id) . '">' . $langs->transnoentities('Cancel') . '</a>';
            $out .= '</form></td>';
        } else {
            $kmText = $km > 0 ? price($km, 0, '', 1, 0) . ' km' : '';
            if ($isTrip && $kmArrival > 0) {
                $kmText = ($km > 0 ? price($km, 0, '', 1, 0) : '?') . ' → ' . price($kmArrival, 0, '', 1, 0) . ' km';
            }
            $out .= '<td class="center nowraponall">' . $kmText;
            if (!empty($permissiontoadd)) {
                // Token carried even though the link only opens the form: at MAIN_SECURITY_CSRF_WITH_TOKEN 3
                // every GET action but a short allow list is refused without one
                $out .= ' <a href="' . dol_escape_htmltag($_SERVER['PHP_SELF'] . '?id=' . $object->id . '&action=edit_mileage&token=' . newToken() . '&event_id=' . (int) $evt->id) . '"';
                $out .= ' title="' . dol_escape_htmltag($langs->transnoentities('CorrectMileage')) . '">' . img_edit() . '</a>';
            }
            $out .= '</td>';
        }
        // The note is HTML (public logbook, mileage correction trace, restricthtml form field): print it as such, sanitized
        $out .= '<td>' . dolPrintHTML((string) $evt->note_private) . '</td>';
        $out .= '<td class="center nowraponall">' . $userStr . '</td>';
        $out .= '<td>' . $linkedHtml . '</td>';
        $out .= '<td class="center"><div class="dolicar-event-media-cell">' . dolicar_get_vehicle_event_media_html((int) $evt->id) . '</div></td>';
        $out .= '</tr>';
    }
} else {
    $out .= '<tr><td colspan="7"><em>' . $langs->transnoentities('NoVehicleHistory') . '</em></td></tr>';
}

$out .= '</table>';

print $out;
