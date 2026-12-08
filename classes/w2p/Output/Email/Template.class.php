<?php
/**
 * Class Template
 *
 * @package Web2project\Output\Email
 */
class w2p_Output_Email_Template
{
    /**
     * Replaces each field name in the message with its value. Array and
     * object values (a budget, a related object) have no text to put in.
     *
     * @param string        $message
     * @param object|array  $object  the object, or its fields as an array
     *
     * @return string
     */
    public function render($message, $object)
    {
        $properties = is_array($object) ? $object : get_object_vars($object);

        foreach($properties as $key => $value) {
            if (is_array($value) || is_object($value)) {
                continue;
            }
            $message = str_replace($key, (string) $value, $message);
        }
        return $message;
    }
}