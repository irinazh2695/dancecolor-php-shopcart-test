<?php

namespace app\models;

/**
 * @property int $id
 * @property int $provider_id
 * @property string $type Базовая, Экспресс
 * @property int $price
 * @property int|null $free_min_amount Минимальная сумма заказа для бесплатной доставки. `null` если не бывает бесплатной. 0 если всегда бесплатная
 */
class Delivery extends \yii\db\ActiveRecord
{
	const TYPE_BASIC = 'basic';
	const TYPE_EXPRESS = 'express';

	/**
	 * Стоимость доставки для заказа.
	 */
	public function count(int $productsTotal): int
	{
		if ($this->free_min_amount !== null && $productsTotal >= $this->free_min_amount) {
			return 0;
		}

		return $this->price;
	}
}