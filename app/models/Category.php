<?php

namespace app\models;

use yii\db\ActiveQuery;

/**
 * @property int $id
 * @property int|null $parent_id
 * @property string $name
 * @property bool $is_visible
 *
 * @property-read Category $parent {@link Category::getParent()}
 */
class Category extends \yii\db\ActiveRecord
{
	public function getParent(): ActiveQuery
	{
		return $this->hasOne(Category::class, ['id' => 'parent_id']);
	}

}