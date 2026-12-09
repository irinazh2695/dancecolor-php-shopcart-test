<?php

namespace app\models;

/**
 * @property int $id
 * @property string $code
 * @property int $value
 * @property bool $is_active
 * @property string|null $expires_at Дата окончания действия промокода; `null` если действует бессрочно
 * @property int $amount_min Минимальная сумма заказа. Если минимальная сумма не задана, значение будет 0
 */
class Promocode extends \yii\db\ActiveRecord
{

}