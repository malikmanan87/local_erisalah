<?php

namespace Config;

use App\Libraries\Backup as BackupLibrary;
use App\Libraries\CurrentUser;
use App\Libraries\DeliveryWorkflow;
use App\Libraries\LetterFiles;
use App\Libraries\LetterNumbers;
use App\Libraries\LetterWorkflow;
use App\Libraries\LogoFile;
use App\Libraries\Notifications;
use App\Libraries\OutgoingWorkflow;
use App\Libraries\SystemSettings;
use CodeIgniter\Config\BaseService;

/**
 * Services Configuration file.
 *
 * Services are simply other classes/libraries that the system uses
 * to do its job. This is used by CodeIgniter to allow the core of the
 * framework to be swapped out easily without affecting the usage within
 * the rest of your application.
 *
 * This file holds any application-specific services, or service overrides
 * that you might need. An example has been included with the general
 * method format you should use for your service methods. For more examples,
 * see the core Services file at system/Config/Services.php.
 */
class Services extends BaseService
{
    public static function backup(bool $getShared = true): BackupLibrary
    {
        if ($getShared) {
            return static::getSharedInstance('backup');
        }

        return new BackupLibrary(db_connect(), config(Backup::class));
    }

    public static function currentUser(bool $getShared = true): CurrentUser
    {
        if ($getShared) {
            return static::getSharedInstance('currentUser');
        }

        return new CurrentUser();
    }

    public static function systemSettings(bool $getShared = true): SystemSettings
    {
        if ($getShared) {
            return static::getSharedInstance('systemSettings');
        }

        return new SystemSettings(db_connect());
    }

    public static function logoFile(bool $getShared = true): LogoFile
    {
        if ($getShared) {
            return static::getSharedInstance('logoFile');
        }

        return new LogoFile();
    }

    public static function letterFiles(bool $getShared = true): LetterFiles
    {
        if ($getShared) {
            return static::getSharedInstance('letterFiles');
        }

        return new LetterFiles();
    }

    public static function letterNumbers(bool $getShared = true): LetterNumbers
    {
        if ($getShared) {
            return static::getSharedInstance('letterNumbers');
        }

        return new LetterNumbers(db_connect());
    }

    public static function letterWorkflow(bool $getShared = true): LetterWorkflow
    {
        if ($getShared) {
            return static::getSharedInstance('letterWorkflow');
        }

        return new LetterWorkflow(db_connect());
    }

    public static function outgoingWorkflow(bool $getShared = true): OutgoingWorkflow
    {
        if ($getShared) {
            return static::getSharedInstance('outgoingWorkflow');
        }

        return new OutgoingWorkflow(db_connect());
    }

    public static function notifications(bool $getShared = true): Notifications
    {
        if ($getShared) {
            return static::getSharedInstance('notifications');
        }

        return new Notifications(db_connect());
    }

    public static function deliveryWorkflow(bool $getShared = true): DeliveryWorkflow
    {
        if ($getShared) {
            return static::getSharedInstance('deliveryWorkflow');
        }

        return new DeliveryWorkflow(db_connect());
    }
}
