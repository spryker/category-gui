<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\CategoryGui\Communication\Form\EventListener;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\CategoryTransfer;
use Generated\Shared\Transfer\NodeTransfer;
use Generated\Shared\Transfer\StoreRelationTransfer;
use Generated\Shared\Transfer\StoreTransfer;
use Spryker\Zed\CategoryGui\Communication\Finder\CategoryStoreWithStateFinder;
use Spryker\Zed\CategoryGui\Communication\Form\CategoryType;
use Spryker\Zed\CategoryGui\Communication\Form\EventListener\CategoryStoreRelationFieldEventSubscriber;
use Spryker\Zed\CategoryGui\Communication\Mapper\CategoryStoreWithStateMapper;
use Spryker\Zed\CategoryGui\Dependency\Facade\CategoryGuiToCategoryFacadeInterface;
use Spryker\Zed\CategoryGui\Dependency\Facade\CategoryGuiToStoreFacadeInterface;
use Spryker\Zed\Kernel\Communication\Form\FormTypeInterface;
use SprykerTest\Zed\CategoryGui\CategoryGuiCommunicationTester;
use Symfony\Component\Form\FormConfigInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormInterface;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group CategoryGui
 * @group Communication
 * @group Form
 * @group EventListener
 * @group CategoryStoreRelationFieldEventSubscriberTest
 * Add your own group annotations below this line
 */
class CategoryStoreRelationFieldEventSubscriberTest extends Unit
{
    /**
     * @uses \Spryker\Zed\CategoryGui\Communication\Form\EventListener\CategoryStoreRelationFieldEventSubscriber::HELP_TEXT_ASSIGN_PARENT_FIRST
     */
    protected const string HELP_TEXT_ASSIGN_PARENT_FIRST = 'If a store is not selectable, please make sure that the parent category is assigned to it first.';

    protected const string STORE_RELATION_FORM_TYPE = 'store-relation-form-type';

    protected const int ID_STORE_DE = 1;

    protected const int ID_STORE_AT = 2;

    protected const int ID_PARENT_CATEGORY_NODE = 10;

    protected CategoryGuiCommunicationTester $tester;

    /**
     * @var array<string, array{type: string, options: array<string, mixed>}>
     */
    protected array $addedFields = [];

    public function testGivenACategoryWithoutParentNodeWhenPreSetDataThenTheStoreRelationFieldIsNotRebuiltWithAHelpText(): void
    {
        // Arrange
        $categoryStoreRelationFieldEventSubscriber = $this->createCategoryStoreRelationFieldEventSubscriber(null);

        // Act
        $categoryStoreRelationFieldEventSubscriber->preSetData(new FormEvent($this->createFormMock(), new CategoryTransfer()));

        // Assert
        $this->assertSame([], $this->addedFields);
    }

    public function testGivenAChildCategoryWhoseParentIsMissingAStoreWhenPreSetDataThenTheStoreRelationFieldShowsTheAssignParentFirstHelpText(): void
    {
        // Arrange
        $categoryStoreRelationFieldEventSubscriber = $this->createCategoryStoreRelationFieldEventSubscriber(
            $this->createParentCategoryTransfer([static::ID_STORE_DE]),
        );

        // Act
        $categoryStoreRelationFieldEventSubscriber->preSetData(new FormEvent($this->createFormMock(), $this->createChildCategoryTransfer()));

        // Assert
        $storeRelationField = $this->addedFields[CategoryType::FIELD_STORE_RELATION];
        $this->assertSame(static::STORE_RELATION_FORM_TYPE, $storeRelationField['type']);
        $this->assertSame(static::HELP_TEXT_ASSIGN_PARENT_FIRST, $storeRelationField['options'][CategoryType::OPTION_HELP]);
        $this->assertSame([static::ID_STORE_AT], $storeRelationField['options'][CategoryType::OPTION_INACTIVE_CHOICES]);
    }

    public function testGivenAChildCategoryWhoseParentIsAssignedToEveryStoreWhenPreSetDataThenTheStoreRelationFieldHasNoHelpText(): void
    {
        // Arrange
        $categoryStoreRelationFieldEventSubscriber = $this->createCategoryStoreRelationFieldEventSubscriber(
            $this->createParentCategoryTransfer([static::ID_STORE_DE, static::ID_STORE_AT]),
        );

        // Act
        $categoryStoreRelationFieldEventSubscriber->preSetData(new FormEvent($this->createFormMock(), $this->createChildCategoryTransfer()));

        // Assert
        $storeRelationField = $this->addedFields[CategoryType::FIELD_STORE_RELATION];
        $this->assertArrayNotHasKey(CategoryType::OPTION_HELP, $storeRelationField['options']);
        $this->assertSame([], $storeRelationField['options'][CategoryType::OPTION_INACTIVE_CHOICES]);
    }

    protected function createCategoryStoreRelationFieldEventSubscriber(
        ?CategoryTransfer $parentCategoryTransfer
    ): CategoryStoreRelationFieldEventSubscriber {
        $categoryFacadeMock = $this->createMock(CategoryGuiToCategoryFacadeInterface::class);
        $categoryFacadeMock->method('findCategory')->willReturn($parentCategoryTransfer);

        $storeFacadeMock = $this->createMock(CategoryGuiToStoreFacadeInterface::class);
        $storeFacadeMock->method('getAllStores')->willReturn([
            (new StoreTransfer())->setIdStore(static::ID_STORE_DE),
            (new StoreTransfer())->setIdStore(static::ID_STORE_AT),
        ]);

        $storeRelationFormTypePluginMock = $this->createMock(FormTypeInterface::class);
        $storeRelationFormTypePluginMock->method('getType')->willReturn(static::STORE_RELATION_FORM_TYPE);

        return new CategoryStoreRelationFieldEventSubscriber(
            new CategoryStoreWithStateFinder($categoryFacadeMock, $storeFacadeMock, new CategoryStoreWithStateMapper()),
            $storeRelationFormTypePluginMock,
        );
    }

    /**
     * @param list<int> $storeIds
     */
    protected function createParentCategoryTransfer(array $storeIds): CategoryTransfer
    {
        $storeRelationTransfer = new StoreRelationTransfer();

        foreach ($storeIds as $idStore) {
            $storeRelationTransfer->addStores((new StoreTransfer())->setIdStore($idStore));
        }

        return (new CategoryTransfer())->setStoreRelation($storeRelationTransfer);
    }

    protected function createChildCategoryTransfer(): CategoryTransfer
    {
        return (new CategoryTransfer())->setParentCategoryNode(
            (new NodeTransfer())->setIdCategoryNode(static::ID_PARENT_CATEGORY_NODE),
        );
    }

    protected function createFormMock(): FormInterface
    {
        $storeRelationFieldConfigMock = $this->createMock(FormConfigInterface::class);
        $storeRelationFieldConfigMock->method('getOptions')->willReturn([]);

        $storeRelationFieldMock = $this->createMock(FormInterface::class);
        $storeRelationFieldMock->method('getConfig')->willReturn($storeRelationFieldConfigMock);

        $formMock = $this->createMock(FormInterface::class);
        $formMock->method('get')->with(CategoryType::FIELD_STORE_RELATION)->willReturn($storeRelationFieldMock);
        $formMock->method('add')->willReturnCallback(function (string $name, string $type, array $options) use ($formMock): FormInterface {
            $this->addedFields[$name] = ['type' => $type, 'options' => $options];

            return $formMock;
        });

        return $formMock;
    }
}
