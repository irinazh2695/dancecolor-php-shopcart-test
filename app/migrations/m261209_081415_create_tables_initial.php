<?php

use yii\db\Migration;

class m261209_081415_create_tables_initial extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
		$this->createTable('user', [
			'id' => $this->primaryKey(),
			'email' => $this->string(100)->null(),
			'phone' => $this->integer(20)->null(),
		]);

		$this->createTable('category', [
			'id' => $this->primaryKey(),
			'parent_id' => $this->integer()->null(),
			'name' => $this->string(255)->notNull()->defaultValue(''),
			'is_visible' => $this->boolean()->defaultValue(true),
		]);

		$this->createTable('product', [
			'id' => $this->primaryKey(),
			'name' => $this->string(255)->notNull()->defaultValue(''),
			'price' => $this->integer()->unsigned()->notNull(),
			'is_visible' => $this->boolean()->defaultValue(true),
			'seller_id' => $this->integer()->notNull(),
		]);

		$this->createTable('catalog', [
			'id' => $this->primaryKey(),
			'product_id' => $this->integer()->notNull(),
			'category_id' => $this->integer()->notNull(),
		]);

		$this->createTable('discount', [
			'id' => $this->primaryKey(),
			'category_id' => $this->integer()->notNull(),
			'value' => $this->integer()->unsigned()->notNull(),
			'is_active' => $this->boolean()->defaultValue(true),
			'start_datetime' => $this->dateTime()->null(),
			'end_datetime' => $this->dateTime()->null(),
		]);

		$this->createTable('promocode', [
			'id' => $this->primaryKey(),
			'code' => $this->string(100)->notNull(),
			'value' => $this->integer()->unsigned()->notNull()->defaultValue(0),
			'is_active' => $this->boolean()->defaultValue(true),
			'expires_at' => $this->datetime()->null(),
			'amount_min' => $this->integer()->unsigned()->notNull()->defaultValue(0),
		]);

		$this->createTable('delivery', [
			'id' => $this->primaryKey(),
			'provider_id' => $this->integer()->notNull(),
			'type' => $this->string(100)->notNull(),
			'price' => $this->integer()->unsigned()->notNull(),
			'free_min_amount' => $this->integer()->unsigned()->null()->defaultValue(0),
		]);

		$this->createTable('seller', [
			'id' => $this->primaryKey(),
			'name' => $this->string(255)->notNull()->defaultValue(''),
		]);

		$this->createTable('order', [
			'id' => $this->primaryKey(),
			'user_id' => $this->integer()->null(),
			'products' => $this->json()->notNull(),
			'promocode_id' => $this->integer()->null(),
			'delivery_id' => $this->integer()->notNull(),
		]);


		// Category
		$this->createIndex('idx-category-parent_id', '{{%category}}', 'parent_id');
		$this->addForeignKey(
			'fk-category-parent_id',
			'{{%category}}',
			'parent_id',
			'{{%category}}',
			'id',
			'CASCADE',
			'CASCADE'
		);

		// Product
		$this->createIndex('idx-product-seller', '{{%product}}', 'seller_id');
		$this->addForeignKey(
			'fk-product-seller',
			'{{%product}}',
			'seller_id',
			'{{%seller}}',
			'id',
			'RESTRICT',
			'CASCADE'
		);

		// Catalog
		// 1. Уникальный составной индекс (защита от дублей + поиск по product_id)
		$this->createIndex(
			'idx-catalog-unique',
			'{{%catalog}}',
			['product_id', 'category_id'],
			true
		);
//		// 2. Отдельный индекс для быстрого поиска по category_id
//		$this->createIndex(
//			'idx-catalog-category_id',
//			'{{%catalog}}',
//			'category_id'
//		);
		// 3. Внешний ключ на таблицу товаров
		$this->addForeignKey(
			'fk-catalog-product_id',
			'{{%catalog}}',
			'product_id',
			'{{%product}}',
			'id',
			'CASCADE',
			'CASCADE'
		);
		// 4. Внешний ключ на таблицу категорий
		$this->addForeignKey(
			'fk-catalog-category_id',
			'{{%catalog}}',
			'category_id',
			'{{%category}}',
			'id',
			'CASCADE',
			'CASCADE'
		);

		// Discount
		$this->createIndex('idx-discount-category', '{{%discount}}', 'category_id');
		$this->addForeignKey(
			'fk-discount-category',
			'{{%discount}}',
			'category_id',
			'{{%category}}',
			'id',
			'CASCADE',
			'CASCADE'
		);

		// Delivery
		$this->createIndex('idx-delivery-seller', '{{%delivery}}', 'provider_id');
		$this->addForeignKey(
			'fk-delivery-seller',
			'{{%delivery}}',
			'provider_id',
			'{{%seller}}',
			'id',
			'CASCADE',
			'CASCADE'
		);

		// Order
		$this->createIndex('idx-order-user', '{{%order}}', 'user_id');
		$this->createIndex('idx-order-promocode', '{{%order}}', 'promocode_id');
		$this->createIndex('idx-order-delivery', '{{%order}}', 'delivery_id');
		$this->addForeignKey(
			'fk-order-user',
			'{{%order}}',
			'user_id',
			'{{%user}}',
			'id',
			'RESTRICT',
			'CASCADE'
		);
		$this->addForeignKey(
			'fk-order-promocode',
			'{{%order}}',
			'promocode_id',
			'{{%user}}',
			'id',
			'RESTRICT',
			'CASCADE'
		);
		$this->addForeignKey(
			'fk-order-delivery',
			'{{%order}}',
			'delivery_id',
			'{{%delivery}}',
			'id',
			'RESTRICT',
			'CASCADE'
		);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
		// Category
		$this->dropForeignKey('fk-category-parent_id', '{{%category}}');
		$this->dropIndex('idx-category-parent_id', '{{%category}}');
		$this->dropTable('{{%category}}');

		// Product
		$this->dropForeignKey('fk-product-seller', '{{%product}}');
		$this->dropIndex('idx-product-seller', '{{%product}}');
		$this->dropTable('{{%product}}');

		// Catalog
		$this->dropForeignKey('fk-catalog-category_id', '{{%catalog}}');
		$this->dropForeignKey('fk-catalog-product_id', '{{%catalog}}');
		//$this->dropIndex('idx-catalog-category_id', '{{%catalog}}');
		$this->dropIndex('idx-catalog-unique', '{{%catalog}}');
		$this->dropTable('{{%catalog}}');

		// Discount
		$this->dropForeignKey('fk-discount-category', '{{%discount}}');
		$this->dropIndex('idx-discount-category', '{{%discount}}');
		$this->dropTable('{{%discount}}');

		// Delivery
		$this->dropForeignKey('fk-delivery-seller', '{{%delivery}}');
		$this->dropIndex('idx-delivery-seller', '{{%delivery}}');
		$this->dropTable('{{%delivery}}');

		// Order
		$this->dropForeignKey('fk-order-user', '{{%order}}');
		$this->dropForeignKey('fk-order-promocode', '{{%order}}');
		$this->dropForeignKey('fk-order-delivery', '{{%order}}');
		$this->dropIndex('idx-order-user', '{{%order}}');
		$this->dropIndex('idx-order-promocode', '{{%order}}');
		$this->dropIndex('idx-order-delivery', '{{%order}}');
		$this->dropTable('{{%order}}');
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m261209_081415_create_tables_initial cannot be reverted.\n";

        return false;
    }
    */
}
