<?php

use yii\db\Migration;

class m261209_125031_drop_table_order extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
		$this->dropForeignKey('fk-order-user', '{{%order}}');
		$this->dropForeignKey('fk-order-promocode', '{{%order}}');
		$this->dropForeignKey('fk-order-delivery', '{{%order}}');
		$this->dropIndex('idx-order-user', '{{%order}}');
		$this->dropIndex('idx-order-promocode', '{{%order}}');
		$this->dropIndex('idx-order-delivery', '{{%order}}');
		$this->dropTable('{{%order}}');
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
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

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m261209_125031_drop_table_order cannot be reverted.\n";

        return false;
    }
    */
}
