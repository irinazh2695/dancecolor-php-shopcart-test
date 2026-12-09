<?php

namespace app\models;

/**
 * @property int $id
 * @property int $category_id
 * @property int $value
 * @property bool $is_active
 * @property string|null $start_datetime Дата начала действия; `null` если действует бессрочно
 * @property string|null $end_datetime Дата окончания действия; `null` если действует бессрочно
 */
class Discount extends \yii\db\ActiveRecord
{

}