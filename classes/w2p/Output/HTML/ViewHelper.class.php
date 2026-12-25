<?php
/**
 * Class w2p_Output_HTML_FormHelper
 *
 * @package web2project\output\html
 * @author  D. Keith Casey, Jr. <contrib@caseysoftware.com>
 */
class w2p_Output_HTML_ViewHelper extends w2p_Output_HTML_Base
{
    /**
     * A field's value for a view page, formatted by its name's suffix; "-"
     * when empty.
     */
    public function addField($fieldName, $fieldValue)
    {
        if ('' == $fieldValue) {
            return '-';
        }

        $pieces = explode('_', $fieldName);
        $suffix = end($pieces);

        switch($suffix) {
            case 'datetime':
                $myDate = intval($fieldValue) ? new w2p_Utilities_Date($this->AppUI->formatTZAwareTime($fieldValue, '%Y-%m-%d %T')) : null;
                $output = $myDate ? $myDate->format($this->dtf) : '-';
                break;
            case 'email':
                $output = w2p_email($fieldValue);
                break;
            case 'url':
                $value = str_replace(array('"', '"', '<', '>'), '', $fieldValue);
                $output = w2p_url($value);
                break;
            case 'owner':
                if (!$fieldValue) {
                    return '-';
                }
                $obj = new CContact();
                $obj->findContactByUserid($fieldValue);
                $link = '?m=users&a=view&user_id='.$fieldValue;
                $output = '<a href="'.$link.'">'.$this->escape($obj->contact_display_name).'</a>';
                break;
            case 'percent':
                $output = round($fieldValue).'%';
                break;
            case 'description':
                $output = w2p_textarea($fieldValue);
                break;
            case 'company':
            case 'department':
            case 'project':
            case 'task':
                if (!$fieldValue) {
                    return '-';
                }
                $class  = 'C'.ucfirst($suffix);
                $obj = new $class();
                $obj->load($fieldValue);
                $field = $suffix.'_name';
                $name = ($fieldValue) ? $obj->$field : '-';
                $link = '?m='. w2p_pluralize($suffix) .'&a=view&'.$suffix.'_id='.$fieldValue;
                $output = '<a href="'.$link.'">' . $this->escape($name) . '</a>';
                break;
            default:
                $output = htmlspecialchars($fieldValue, ENT_QUOTES);
        }

        return $output;
    }

    /**
     * Prints addField().
     *
     * @return void
     */
    public function showField($fieldName, $fieldValue)
    {
        echo $this->addField($fieldName, $fieldValue);
    }

    /**
     * Prints an address, one part per line, with a small "Map" link after it
     *   that opens the address in Google Maps. With no address there is no
     *   link.
     *
     * @param string $name   the field prefix, such as 'company' or 'contact'
     * @param object $object the record holding <prefix>_address1 and the rest
     *
     * @return void
     */
    public function showAddress($name, $object)
    {
        echo $this->addAddress($name, $object);
    }

    /**
     * The markup showAddress() prints.
     *
     * @param string $name   the field prefix, such as 'company' or 'contact'
     * @param object $object the record holding <prefix>_address1 and the rest
     *
     * @return string
     */
    public function addAddress($name, $object)
    {
        $countries = w2PgetSysVal('GlobalCountries');

        $value = function ($field) use ($object, $name) {
            return trim((string) ($object->{$name . '_' . $field} ?? ''));
        };
        $escape = function ($text) {
            return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
        };
        $country = $value('country');
        $countryName = ('' !== $country) ? (string) ($countries[$country] ?? $country) : '';

        $cityLine = $value('city');
        if ('' !== $value('state')) {
            $cityLine .= ('' !== $cityLine ? ' ' : '') . $value('state');
        }
        if ('' !== $value('zip')) {
            $cityLine .= ('' !== $cityLine ? ', ' : '') . $value('zip');
        }
        $lines = array_values(array_filter(
            array($value('address1'), $value('address2'), $cityLine, $countryName),
            'strlen'
        ));
        if (!$lines) {
            return '';
        }

        $output  = '<span class="d-inline-block align-top w2p-address">';
        $output .= implode('<br />', array_map($escape, $lines));
        $url = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode(html_entity_decode(implode(', ', $lines), ENT_QUOTES, 'UTF-8'));
        $output .= ' <a class="w2p-map-link text-nowrap" href="' . $escape($url) . '" target="_blank" rel="noopener">';
        $output .= '<i class="bi bi-geo-alt" aria-hidden="true"></i> ' . $escape($this->AppUI->_('Map'));
        $output .= w2p_new_window_note($this->AppUI) . '</a>';
        $output .= '</span>';

        return $output;
    }
}