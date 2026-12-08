<?php
/**
 * Properties a class works out itself rather than reading from its table
 * (w2p_Core_BaseObject::$_derivedProperties). They are declared, as PHP 8.2
 * expects, and bind() never fills them from a posted form, so store() can't
 * be made to write them as columns.
 *
 * @package    web2project
 * @subpackage unit_tests
 */

class w2p_Core_DerivedPropertiesTest extends CommonSetup
{
    public static function derivedProperties()
    {
        return array(
            'project budget'      => array('CProject', 'budget', array()),
            'project departments' => array('CProject', 'stored_departments', array()),
            'project contacts'    => array('CProject', 'stored_contacts', array()),
            'task budget'         => array('CTask', 'budget', array()),
            'contact login name'  => array('CContact', 'user_username', null),
            'file message'        => array('CFile', '_message', null),
            'file project'        => array('CFile', '_project', null),
            'file task'           => array('CFile', '_task', null),
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('derivedProperties')]
    public function testDeclaredAndLeftAloneByBind($class, $property, $default)
    {
        $obj = new $class();
        $this->assertTrue(property_exists($obj, $property));
        $this->assertSame($default, $obj->$property);

        $obj->bind(array($property => 'posted'));
        $this->assertSame($default, $obj->$property);

        // with a prefix too
        $obj->bind(array('x_' . $property => 'posted', $property => 'posted'), 'x_');
        $this->assertSame($default, $obj->$property);
    }

    /**
     * The user form posts user_username and binds the contact from the same
     * $_POST: the contact's other fields still bind.
     */
    public function testTheContactStillBindsItsOwnFields()
    {
        $contact = new CContact();
        $contact->bind(array('user_username' => 'bob', 'contact_first_name' => 'Bob'));

        $this->assertNull($contact->user_username);
        $this->assertSame('Bob', $contact->contact_first_name);
    }
}
