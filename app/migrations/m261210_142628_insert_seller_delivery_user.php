<?php

use yii\db\Migration;

class m261210_142628_insert_seller_delivery_user extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
		// Sellers
		$this->insert('{{%seller}}', ['id' => 1, 'name' => "ООО «Альфа»"]);
		$this->insert('{{%seller}}', ['id' => 2, 'name' => "ИП Иванов"]);
		
		// Delivery
		$this->batchInsert(
			'{{%delivery}}',
			['id', 'provider_id', 'type', 'price', 'free_min_amount'],
			[
				[1, 1, 'basic', 499,  5000],
				[2, 1, 'express', 1199, null],
				[3, 2, 'basic', 199,  3000],
				[4, 2, 'express', 899,  10000], // порог задан специально: экспресс его игнорирует
			]
		);

		// Зарегистрированный пользователь для кейсов
		$this->insert('{{%user}}', ['id' => 1, 'email' => 'test@example.com', 'phone' => '79000000000']);
	}

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
		$this->delete('{{%seller}}');
		$this->delete('{{%delivery}}');
		$this->delete('{{%user}}');
	}

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m261210_142628_insert_data_initial cannot be reverted.\n";

        return false;
    }
    */
}
