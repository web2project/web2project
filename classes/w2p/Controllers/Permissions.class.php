<?php
/**
 * Class Permissions
 *
 * @package Web2project\Controllers
 */
class w2p_Controllers_Permissions extends w2p_Controllers_Base
{
    /**
     * Adds or deletes a permission from the user's permissions form; sets the
     * message and resultPath.
     *
     * @param \w2p_Core_CAppUI $AppUI
     * @param array            $myArray
     */
    public function process(\w2p_Core_CAppUI $AppUI, array $myArray)
    {
        if (!canEdit('users')) {
            $this->resultPath = ACCESS_DENIED;
            return $AppUI;
        }

        $action = ($this->delete) ? 'deleted' : 'stored';
        if ($this->delete) {
            // Only one of this user's own permissions, on modules this user
            // may grant; never a role's.
            $this->success = $this->object->canDeleteUserPermission((int) $myArray['permission_id'], (int) $myArray['permission_user'])
                && $this->object->del_acl((int) $myArray['permission_id']);
        } else {
            $this->success = $this->object->addUserPermission();
        }

        if ($this->success) {
            $AppUI->setMsg($this->prefix.' '.$action, UI_MSG_OK, true);
            $this->resultPath = $this->successPath;

            $this->object->recalcPermissions(null, (int) $myArray['permission_user']);
        } else {
            $AppUI->setMsg('Modifying the permissions was not successful', UI_MSG_ERROR);
            $this->resultPath = $this->errorPath;

            $AppUI->holdObject($this->object);
        }

        return $AppUI;
    }
}