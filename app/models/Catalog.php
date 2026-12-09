<?php

namespace app\models;

use yii\db\ActiveQuery;

/**
 * @property int $id
 * @property int $product_id
 * @property int $category_id
 * 
 * @property-read Category $category
 */
class Catalog extends \yii\db\ActiveRecord
{
	/**
	 * Для выборки категорий продукта
	 */
	public function getCategory(): ActiveQuery
	{
		return $this->hasOne(Category::class, ['id' => 'category_id']);
	}

}