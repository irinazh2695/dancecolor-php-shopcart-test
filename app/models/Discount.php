<?php

namespace app\models;

use DateTimeImmutable;
use DateTimeZone;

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
	/**
	 * Все активные акции, сгруппированные по category_id.
	 * Если у категории несколько действующих акций — берём максимальную
	 * (скидки не суммируются).
	 * Результат кешируется на время запроса: findForCategory вызывает этот
	 * метод для каждой категории каждого товара, но запрос к БД выполняется один.
	 *
	 * @return array<int, float> [category_id => максимальный процент]
	 */
	public static function findActiveAll(DateTimeImmutable $now): array
	{
		static $cache = [];

		$key = $now->getTimestamp();
		if (isset($cache[$key])) {
			return $cache[$key];
		}

		$tz = new DateTimeZone('Europe/Moscow');

		$map = [];
		/** @var Discount $discount */
		foreach (self::find()->where(['is_active' => true])->all() as $discount) {
			$start = $discount->start_datetime !== null
				? new DateTimeImmutable($discount->start_datetime, $tz)
				: null;
			$end = $discount->end_datetime !== null
				? new DateTimeImmutable($discount->end_datetime, $tz)
				: null;

			if (($start !== null && $start > $now) || ($end !== null && $end < $now)) {
				continue;
			}

			$id = $discount->category_id;
			$map[$id] = max($map[$id] ?? 0.0, (float)$discount->value);
		}

		return $cache[$key] = $map;
	}

	/**
	 * Максимальная действующая скидка для категории и её видимых предков
	 * (акция категории распространяется на вложенные категории).
	 */
	public static function findForCategory(Category $category, DateTimeImmutable $now): float
	{
		$map = self::findActiveAll($now);

		$percent = 0.0;
		$seen = [];
		$current = $category;

		while ($current !== null && !isset($seen[$current->id])) {
			$seen[$current->id] = true;
			if ((int)$current->is_visible === 1) {
				$percent = max($percent, $map[(int)$current->id] ?? 0.0);
			}
			$current = $current->parent;
		}

		return $percent;
	}
}