<?php

namespace app\models;

use yii\db\ActiveQuery;

/**
 * @property int $id
 * @property string $name
 * @property int price
 * @property bool $is_visible
 * @property int $seller_id
 * 
 * @property-read Category[] $categories {@link Product::getCategories()}
 */
class Product extends \yii\db\ActiveRecord
{
	/**
	 * Категории, в которых состоит товар
	 */
	public function getCategories(): ActiveQuery
	{
		return $this->hasMany(Catalog::class, ['product_id' => 'id']);
	}

}