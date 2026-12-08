<?php

namespace app\models;

/**
 * @property int $id
 * @property int $provider_id
 * @property string $type Базовая, Экспресс
 * @property int $price
 * @property float|null $free_min_amount Минимальная сумма заказа для бесплатной доставки. `null` если не бывает бесплатной. 0 если всегда бесплатная
 */
class Delivery
{

}