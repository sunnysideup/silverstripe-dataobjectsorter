<?php

namespace Sunnysideup\DataObjectSorter;

use RuntimeException;
use InvalidArgumentException;
use Override;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\Model\ArrayData;
use SilverStripe\ORM\DataList;
use SilverStripe\ORM\DataObject;
use SilverStripe\Core\Convert;
use SilverStripe\Security\Security;
use SilverStripe\Security\SecurityToken;
use SilverStripe\Versioned\Versioned;
use Sunnysideup\DataObjectSorter\Api\DataObjectSorterRequirements;

/**
 * Class \Sunnysideup\DataObjectSorter\DataObjectOneFieldUpdateController
 */
class DataObjectOneFieldUpdateController extends DataObjectSortBaseClass
{
    private static $allowed_actions = [
        'updatefield' => DataObjectSortBaseClass::CAN_DO_STUFF,
        'show' => DataObjectSortBaseClass::CAN_DO_STUFF,
    ];

    /**
     * make sure to also change in routes if you change this link.
     *
     * @var string
     */
    private static $url_segment = 'dataobjectonefieldupdate';

    private static $page_size = 5000;

    private static $field;

    private static $_objects;

    private static $_objects_without_field;

    /**
     * @param string $where
     * @param string $sort
     *
     * @return string
     */
    public static function popup_link_only(
        string $className,
        string $fieldName,
        mixed $where = '',
        mixed $sort = '',
        ?string $titleField = 'Title',
        ?string $linkText = null
    ) {
        $params = self::params_builder(
            [
                'where' => $where,
                'sort' => $sort,
                'titleField' => $titleField,
                'linkText' => $linkText,
            ]
        );

        return self::link_only_maker(
            DataObjectOneFieldUpdateController::class,
            'show/' . self::classNameToString($className) . '/' . $fieldName,
            $params
        );
    }

    /**
     * @param string $where
     * @param string $sort
     */
    public static function popup_link(
        string $className,
        string $fieldName,
        mixed $where = '',
        mixed $sort = '',
        ?string $linkText = null,
        ?string $titleField = 'Title'
    ): string {
        if ($linkText) {
            $myLinkText = $linkText;
        } else {
            $myLinkText = _t(
                'Sunnysideup\DataObjectSorter.DataObjectOneFieldUpdateController.CLICKHERETOEDIT',
                'edit this field across records'
            );
        }

        $state = self::turnStateIntoFilterAndSort($className, $where, $sort);
        $link = self::popup_link_only($className, $fieldName, $state['filter'], $state['sort'], $titleField, $linkText);
        return self::link_html_maker(
            $link,
            'modalPopUp modal-popup',
            'editOne' . self::classNameToString($className) . $fieldName,
            $myLinkText
        );
    }

    public static function button_link(
        string $className,
        string $fieldName,
        ?string $where = '',
        ?string $sort = '',
        ?string $linkText = 'click here to edit',
        ?string $titleField = 'Title',
    ): string {
        if ($linkText) {
            $myLinkText = $linkText;
        } else {
            $myLinkText = _t(
                'Sunnysideup\DataObjectSorter.DataObjectOneFieldUpdateController.CLICKHERETOEDIT',
                'click here to edit'
            );
        }

        $link = self::popup_link_only($className, $fieldName, $where, $sort, $titleField, $linkText);
        return self::button_maker(
            $link,
            'modalPopUp modal-popup',
            'editOne' . self::classNameToString($className) . $fieldName,
            $myLinkText
        );
    }

    public function updatefield($request = null)
    {
        // This changes data so it can not be done with a link (GET): the request has to come from our own page.
        if (! $request || ! $request->isPOST() || ! SecurityToken::inst()->checkRequest($request)) {
            return $this->httpError(403, 'Please use the form on the page to make changes.');
        }

        Versioned::set_reading_mode('Stage.Stage');
        $updateMessage = '';
        $updateCount = 0;
        $className = $this->SecureClassNameToBeUpdated();
        $field = $request->param('OtherID');
        $titleField = (string) $request->requestVar('titleField');
        $ids = trim((string) $request->requestVar('id')) !== '' && trim((string) $request->requestVar('id')) !== '0' ? explode(',', (string) $request->requestVar('id')) : [];
        $newValue = $request->requestVar('value');
        $currentUserID = (int) Security::getCurrentUser()?->ID;
        if (0 !== $currentUserID) {
            if (class_exists($className) && [] !== $ids && ($newValue || 0 === (int) $newValue)) {
                foreach ($ids as $id) {
                    if ((int) $id > 0) {
                        /** @var null|DataObject $obj */
                        $obj = $className::get_by_id($id);
                        if ($obj) {
                            if ($obj->hasDatabaseField($field)) {
                                // important security check!
                                if ($obj->canEdit()) {
                                    $obj->{$field} = $newValue;
                                    $this->writeAndPublish($obj);
                                    $title = Convert::raw2xml((string) $this->getTitleForObject($obj, $titleField));

                                    $newValueObject = $obj->dbObject($field);
                                    $newValueFancy = Convert::raw2xml((string) ($newValueObject->hasMethod('Nice') ? $newValueObject->Nice() : $newValueObject->Raw()));
                                    ++$updateCount;
                                    $updateMessage .= "
                                        Record updated:
                                        <i class=\"fieldTitle\">" . Convert::raw2xml((string) $this->SecureFieldToBeUpdatedNice()) . "</i>
                                        for <u><i class=\"recordTitle\">" . $title . '</i></u>
                                        updated to <i class="newValue">' . $newValueFancy . '</i><br />';
                                }
                            } else {
                                throw new RuntimeException('field does not exist');
                            }
                        } else {
                            throw new RuntimeException(sprintf('could not find record: %s, %s ', $className, $id));
                        }
                    }
                }

                if ($updateCount > 1) {
                    return $updateCount . ' records updated';
                }

                return $updateMessage;
            }
            throw new RuntimeException(sprintf("data object specified: '%s' or id count: '", $className) . count($ids) . sprintf("' or newValue: '%s' is not valid", $newValue));
        }
        throw new InvalidArgumentException('you need to be logged in to make the changes');

        return null;
    }

    //used in template
    public function DataObjectsToBeUpdated()
    {
        Versioned::set_reading_mode('Stage.Stage');
        if (null === self::$_objects) {
            $field = $this->SecureFieldToBeUpdated();
            $records = $this->getRecordsPaginated();
            $arrayList = ArrayList::create();
            if ($records->exists()) {
                foreach ($records as $obj) {
                    // important security check!
                    if ($obj->canEdit()) {
                        $ids[$obj->ID] = $obj->ID;
                        // important!
                        $obj->FormField = $this->getFormField($obj, $field);
                        $obj->FormField->setName(self::classNameToString($obj->ClassName) . '/' . $obj->ID);
                        //3.0TODO Check that I work vvv.
                        $obj->FormField->addExtraClass('updateField');
                        $obj->FieldToBeUpdatedValue = $obj->{$field};
                        $obj->FormField->setValue($obj->{$field});
                        $titleField = $this->request->requestVar('titleField');
                        $title = $this->getTitleForObject($obj, $titleField);
                        $arrayList->push(ArrayData::create(['FormField' => $obj->FormField, 'MyTitle' => $title]));
                    }
                }
            }

            self::$_objects = $arrayList;
            self::$_objects_without_field = $records;
        }

        return self::$_objects;
    }

    /**
     * retun a list of objects
     * we need it like this for pagination....
     *
     * @return DataList
     */
    public function PaginatedListItems()
    {
        $this->DataObjectsToBeUpdated();

        return self::$_objects_without_field;
    }

    #[Override]
    protected function init()
    {
        //must set this first ...
        DataObjectSorterRequirements::theme_fix();
        parent::init();
        DataObjectSorterRequirements::popup_requirements(
            'onefield',
        );
        DataObjectSorterRequirements::url_variable(
            DataObjectOneFieldUpdateController::class,
            'DataObjectOneFieldUpdateURL'
        );
    }
}
