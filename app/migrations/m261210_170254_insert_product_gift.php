<?php

use yii\db\Migration;

class m261210_170254_insert_product_gift extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
		$this->insert('{{%product}}',
			[
				'id' => 11,
				'name' => 'Брелок',
				'price' => 0,
				'seller_id' => 1, // заполнен продавец, чтобы не нарушать связь с таблицей seller
				'is_visible' => false,
			]
		);

		$this->insert('{{%catalog}}', ['product_id' => 11, 'category_id' => 13]);

		// скрываем категорию "Прочее"
		$this->update('{{%category}}', ['is_visible' => false], ['id' => 13]);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->delete('{{%product}}', ['id' => 11]);
		$this->update('{{%category}}', ['is_visible' => true], ['id' => 13]);
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m261210_170254_insert_product_gift cannot be reverted.\n";

        return false;
    }
    */
}
