<?php
/** @var w2p_Core_CAppUI $AppUI */
if (!defined('W2P_BASE_DIR')) {
	die('You should not access this file directly.');
}
// @todo    convert to template

global $AppUI, $tab, $m;

$days = ($tab == 0) ? 30 : 0;
$searchString = w2PgetParam($_POST, 'search_string', '');
if ('' == $searchString) {
    $searchString = ((0 < $tab) && ($tab < 27)) ? chr(64 + $tab) : '';
    $searchString = (0 == $tab) ? '' : $searchString;
} else {
    $AppUI->setState('ContactsIdxTab', 27);
}

$AppUI->setState('ContIdxWhere', $searchString);

$where = $AppUI->getState('ContIdxWhere') ? $AppUI->getState('ContIdxWhere') : '%';

$contact = new CContact();
$rows = $contact->search($where, $days);

$countries = w2PgetSysVal('GlobalCountries');

unset($carr);
$carrWidth = 4;

// The cards go into up to four columns of the same height (9 contacts
// make three columns of 3, not 4, 4 and 1).
$rows = is_array($rows) ? array_values($rows) : array();
$rn = count($rows);
if ($rn > 0) {
    $carr = array_chunk($rows, (int) ceil($rn / $carrWidth));
}

$tdw = floor(100 / $carrWidth);

$df = $AppUI->getPref('SHDATEFORMAT');
$df .= ' ' . $AppUI->getPref('TIMEFORMAT');

// optional fields shown in the list (could be modified to allow brief and verbose, etc)
$showfields = array('contact_address1' => 'contact_address1',
	'contact_address2' => 'contact_address2', 'contact_city' => 'contact_city',
	'contact_state' => 'contact_state', 'contact_zip' => 'contact_zip',
	'contact_country' => 'contact_country', 'contact_company' => 'contact_company',
	'company_name' => 'company_name', 'dept_name' => 'dept_name',
    'contact_phone' => 'contact_phone', 'contact_email' => 'contact_email',
    'contact_job'=>'contact_job');
$contactMethods = array('phone_alt', 'phone_mobile', 'phone_fax');
$methodLabels = w2PgetSysVal('ContactMethods');
// The contacts with projects get a projects icon: one query for all cards.
$withProjects = array_flip(CContact::withProjects(is_array($rows) ? array_column($rows, 'contact_id') : array()));

?>
<div class="row g-2 contacts">
    <?php for ($z = 0; $z < $carrWidth; $z++) {
        if (!isset($carr[$z])) {
            continue;
        }
        ?>
        <div class="col-12 col-md-6 col-xl-3 contacts-column">
            <?php for ($x = 0, $x_cmp = count($carr[$z]); $x < $x_cmp; $x++) { ?>
                <div class="card mb-2 std contact-info">
                    <?php
                    $contactid = $carr[$z][$x]['contact_id'];
                    // Each card's action links name the contact (WCAG 2.4.9).
                    $contactName = ' ' . htmlspecialchars(trim($carr[$z][$x]['contact_first_name'] . ' ' . $carr[$z][$x]['contact_last_name']), ENT_QUOTES, 'UTF-8', false);
                    ?>
                    <div class="card-header d-flex align-items-start gap-2 py-1 px-2">
                        <a class="me-auto" href="./index.php?m=contacts&amp;a=view&amp;contact_id=<?php echo $contactid; ?>"><strong><?php echo htmlspecialchars(($carr[$z][$x]['contact_title'] ? $carr[$z][$x]['contact_title'] . ' ' : '') . $carr[$z][$x]['contact_first_name'] . ' ' . $carr[$z][$x]['contact_last_name'], ENT_QUOTES, 'UTF-8'); ?></strong></a>
                        <span class="d-inline-flex gap-1 text-nowrap">
                            <?php
                            if (isset($withProjects[(int) $contactid])) {
                                echo '<a href="" aria-label="' . $AppUI->_('Projects') . $contactName . ' ' . w2p_new_window_text() . '" onclick="	window.open(\'./index.php?m=public&a=selector&dialog=1&callback=goProject&table=projects&user_id=' . $carr[$z][$x]['contact_id'] . '\', \'selector\', \'left=50,top=50,height=250,width=400,resizable\');return false;">' . w2PshowImage('projects.png', '', '', $m, 'click to view projects associated with this contact') . '</a>';
                            }
                            ?>
                            <a href="?m=contacts&amp;a=addedit&amp;contact_id=<?php echo $contactid; ?>" aria-label="<?php echo $AppUI->_('Edit') . $contactName; ?>"><?php
                                echo w2PtoolTip($m, 'edit this contact') . w2PshowImage('icons/pencil.gif') . w2PendTip();
                            ?></a>
                            <a href="?m=contacts&amp;a=vcardexport&amp;suppressHeaders=true&amp;contact_id=<?php echo $contactid; ?>" aria-label="<?php echo $AppUI->_('Export vCard for') . $contactName; ?>"><?php
                                echo w2PtoolTip($m, 'export vCard of this contact') . w2PshowImage('vcard.png') . w2PendTip();
                            ?></a>
                            <?php
                            if ($carr[$z][$x]['user_id']) {
                                echo '<a href="./index.php?m=users&amp;a=view&amp;user_id=' . $carr[$z][$x]['user_id'] . '" aria-label="' . $AppUI->_('View user') . $contactName . '">';
                                echo w2PtoolTip($m, 'This Contact is also a User, click to view its details.') . w2PshowImage('icons/users.gif') . w2PendTip();
                                echo '</a>';
                            }
                            ?>
                        </span>
                    </div>
                    <div class="card-body py-1 px-2 small">
                        <?php
                            reset($showfields);
                            $s = '';
                            // City, state and ZIP share a line, as on the contact's page
                            // ("Noblesville IN, 46060").
                            $cityLine = trim((string) ($carr[$z][$x]['contact_city'] ?? ''));
                            $state = trim((string) ($carr[$z][$x]['contact_state'] ?? ''));
                            $zip = trim((string) ($carr[$z][$x]['contact_zip'] ?? ''));
                            if ('' !== $state) {
                                $cityLine .= ('' !== $cityLine ? ' ' : '') . $state;
                            }
                            if ('' !== $zip) {
                                $cityLine .= ('' !== $cityLine ? ', ' : '') . $zip;
                            }
                            foreach($showfields as $key => $val) {
                                if ('contact_city' == $val) {
                                    if ('' !== $cityLine) {
                                        $s .= '<div class="hilite">' . htmlspecialchars($cityLine, ENT_QUOTES, 'UTF-8') . '</div>';
                                    }
                                    continue;
                                }
                                if ('contact_state' == $val || 'contact_zip' == $val) {
                                    continue;
                                }
                                if (isset($carr[$z][$x][$key]) && mb_strlen($carr[$z][$x][$key]) > 0) {
                                    // Contact fields are stored as typed: escape them for the page.
                                    $text = htmlspecialchars((string) $carr[$z][$x][$key], ENT_QUOTES, 'UTF-8');
                                    if ($val == 'contact_email') {
                                        $s .= '<div class="hilite">' . w2p_email($carr[$z][$x][$key]) . '</div>';
                                    } elseif ($val == 'contact_company' && is_numeric($carr[$z][$x][$key])) {
                                        //Don't do a thing
                                    } elseif ($val == 'company_name') {
                                        $s .= '<div>' . $AppUI->_('Company') . ': <span class="hilite">' . $text . '</span></div>';
                                    } elseif ($val == 'contact_job') {
                                        $s .= '<div>' . $AppUI->_('Job Title') . ': <span class="hilite">' . $text . '</span></div>';
                                    } elseif ($val == 'dept_name') {
                                        $s .= '<div>' . $AppUI->_('Department') . ': <span class="hilite">' . $text . '</span></div>';
                                    } elseif ($val == 'contact_country' && $carr[$z][$x][$key]) {
                                        $s .= '<div class="hilite">' . htmlspecialchars((string) ($countries[$carr[$z][$x][$key]] ?? $carr[$z][$x][$key]), ENT_QUOTES, 'UTF-8') . '</div>';
                                    } elseif ($val == 'contact_phone') {
                                        $s .= '<div>' . $AppUI->_('Work Phone') . ': <span class="hilite">' . $text . '</span></div>';
                                    } elseif ($val != 'contact_country') {
                                        $s .= '<div class="hilite">' . $text . '</div>';
                                    }
                                }
                            }
                            echo $s;
                        ?>
                    </div>
                </div>
            <?php } ?>
        </div>
    <?php } ?>
</div>
