<?php
/**
 * Class w2p_FileSystem_Interface
 *
 * This is the standard interface for all of the filesystem operations.
 *
 * @package web2project\filesystem
 */
interface w2p_Interfaces_FileSystem
{
    /**
     * Whether files can be stored.
     */
    public function isWritable();
    /**
     * Moves a file to its project's folder after its project changed.
     *
     * @param \CFile $file
     */
    public function move(CFile $file, $old_project_id, $actual_file_name);
    /**
     * Copies a stored file; returns the copy's name, or false.
     */
    public function duplicate($old_project_id, $actual_file_name, $AppUI);
    /**
     * Stores an upload for the file.
     *
     * @param \CFile $file
     */
    public function moveTemp(CFile $file, $upload_info, $AppUI);
    /**
     * Deletes the stored file.
     *
     * @param \CFile $file
     */
    public function delete(CFile $file);
    /**
     * Whether the stored file exists.
     */
    public function exists($project_id, $filename);
    /**
     * Prints the stored file's contents.
     */
    public function read($project_id, $filename);
}