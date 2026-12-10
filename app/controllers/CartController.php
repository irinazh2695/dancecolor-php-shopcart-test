<?php

declare(strict_types=1);

namespace app\controllers;

use DateTimeImmutable;
use DateTimeZone;
use Yii;
use app\models\Delivery;
use app\models\Discount;
use app\models\Product;
use app\models\Promocode;
use app\models\Seller;
use app\models\User;
use yii\rest\Controller;
use yii\web\BadRequestHttpException;
use yii\web\NotFoundHttpException;
use yii\web\UnprocessableEntityHttpException;

class CartController extends Controller
{
	private const TZ = 'Europe/Moscow';

	/** Скидка зарегистрированного покупателя, % */
	private const REGISTERED_DISCOUNT_PERCENT = 5;

	/** id товара, который выдаётся как подарок за заказ */
	private const GIFT_PRODUCT_ID = 11;

	/** Минимальная сумма товаров (со скидками, без доставки) для получения подарка, руб. */
	private const GIFT_MIN_AMOUNT = 3000;

	public function verbs(): array
	{
		return [
			'calculate' => ['POST'],
		];
	}

	/**
	 * POST /cart/calculate
	 * Тело запроса:
	 *   user_id (int|null), products (array), promocode (string|null), delivery (int)
	 */
	public function actionCalculate(): array
	{
		$data = Yii::$app->request->getBodyParams();
		if (!is_array($data)) {
			throw new BadRequestHttpException('Тело запроса должно быть JSON-объектом.');
		}

		$now = new DateTimeImmutable('now', new DateTimeZone(self::TZ));

		$userId = $data['user_id'] ?? null;
		$user   = $userId === null ? null : User::findOne($userId);

		$quantities = $this->collectQuantities($data['products'] ?? null);

		$deliveryId = $data['delivery'] ?? null;
		if ($deliveryId === null) {
			throw new BadRequestHttpException('Не передан id доставки.');
		}
		$delivery = Delivery::findOne($deliveryId);
		if ($delivery === null) {
			throw new NotFoundHttpException("Вариант доставки #{$deliveryId} не найден.");
		}

		$promocode = Promocode::findActive($data['promocode'] ?? null, $now);

		[$lines, $productsTotal] = $this->buildLines($quantities, $user, $promocode, $now);

		// Минимальная сумма для промокода — сумма товаров со всеми скидками, без доставки.
		if ($promocode !== null && (int)$productsTotal < $promocode->amount_min) {
			throw new UnprocessableEntityHttpException(sprintf(
				'Промокод «%s» действует для заказов от %s руб.',
				$promocode->code,
				$promocode->amount_min
			));
		}

		$deliveryPrice = $delivery->count($productsTotal);

		return [
			'items'    => $lines,
			'gift'     => $this->resolveGift($productsTotal),
			'delivery' => [
				'id'          => $delivery->id,
				'type'        => $delivery->type,
				'provider_id' => $delivery->provider_id,
				'price'       => $deliveryPrice,
				'is_free'     => $deliveryPrice === 0,
			],
			'promocode'   => $promocode === null ? null : [
				'code'    => $promocode->code,
				'percent' => (float)$promocode->value,
			],
			'items_total'    => $productsTotal,
			'delivery_price' => $deliveryPrice,
			'total'          => $productsTotal + $deliveryPrice,
			'payments'       => $this->buildPayments($lines, $delivery, $deliveryPrice),
		];
	}

	/**
	 * Нормализация списка товаров в [product_id => quantity].
	 * Каждый элемент — объект вида {"id": int, "quantity": int}.
	 */
	private function collectQuantities($raw): array
	{
		if (!is_array($raw) || $raw === []) {
			throw new BadRequestHttpException('Поле "products" должно быть непустым массивом.');
		}

		$items = [];
		foreach ($raw as $index => $entry) {
			if (!is_array($entry)) {
				throw new BadRequestHttpException("products[{$index}]: ожидался объект.");
			}

			$id  = $entry['id'] ?? null;
			$qty = $entry['quantity'] ?? null;

			$isId  = is_int($id) || (is_string($id) && ctype_digit($id));
			$isQty = is_int($qty) || (is_string($qty) && ctype_digit($qty));
			if (!$isId || (int)$id < 1 || !$isQty || (int)$qty < 1) {
				throw new BadRequestHttpException(
					"products[{$index}]: ожидаются id товара и положительное количество."
				);
			}

			$items[(int)$id] = ($items[(int)$id] ?? 0) + (int)$qty;
		}

		return $items;
	}

	/**
	 * @param array<int, int> $quantities
	 * @return array{0: list<array>, 1: int} [строки корзины, сумма по товарам]
	 * @throws NotFoundHttpException
	 */
	private function buildLines(
		array $quantities,
		?User $user,
		?Promocode $promocode,
		DateTimeImmutable $now
	): array {
		$promoPercent = $promocode !== null ? $promocode->value : 0;

		$lines = [];
		$productsTotal = 0;

		foreach ($quantities as $productId => $quantity) {
			/** @var Product|null $product */
			$product = Product::find()
				->where(['id' => $productId, 'is_visible' => true])
				->with('categories.category')
				->one();
			if ($product === null) {
				throw new NotFoundHttpException("Товар #{$productId} не найден или скрыт.");
			}

			// Лучшая скидка по категориям товара (с учётом вложенности).
			// Акции между собой не суммируются, но скидка зарегистрированного
			// и промокод суммируются с ними.
			$categoryPercent = 0;
			foreach ($product->categories as $catalog) {
				if ($catalog->category !== null) {
					$categoryPercent = max(
						$categoryPercent,
						Discount::findForCategory($catalog->category, $now)
					);
				}
			}

			$percent = min(
				100,
				$categoryPercent
				+ ($user !== null ? self::REGISTERED_DISCOUNT_PERCENT : 0)
				+ $promoPercent
			);

			$discountedUnit = (int) round($product->price * (1 - $percent / 100));
			$linePrice      = $discountedUnit * $quantity;

			$lines[] = [
				'product_id'        => $product->id,
				'name'              => $product->name,
				'seller_id'         => $product->seller_id,
				'quantity'          => $quantity,
				'unit_price'        => $product->price,
				'discount_percent'  => $percent,
				'price'             => $linePrice,
			];

			$productsTotal += $linePrice;
		}

		return [$lines, $productsTotal];
	}

	/**
	 * Оплата делится на два платежа — по продавцам.
	 * Стоимость доставки уходит продавцу, выбранному доставщиком.
	 */
	private function buildPayments(array $lines, Delivery $delivery, int $deliveryPrice): array
	{
		$amounts = [];
		foreach (Seller::find()->all() as $seller) {
			$amounts[(int)$seller->id] = 0;
		}

		foreach ($lines as $line) {
			$amounts[$line['seller_id']] += $line['price'];
		}
		$amounts[$delivery->provider_id] += $deliveryPrice;

		$payments = [];
		foreach ($amounts as $sellerId => $amount) {
			$payments[] = ['seller_id' => $sellerId, 'amount' => $amount];
		}

		return $payments;
	}

	/**
	 * Подарок задаётся константами контроллера: GIFT_PRODUCT_ID и GIFT_MIN_AMOUNT.
	 * Цена подарка — 0, в платежи он не попадает.
	 * Если товара с GIFT_PRODUCT_ID нет в базе — не валим запрос,
	 * а просто не дарим подарок.
	 */
	private function resolveGift(int $productsTotal): ?array
	{
		if ($productsTotal < self::GIFT_MIN_AMOUNT) {
			return null;
		}

		$gift = Product::findOne(self::GIFT_PRODUCT_ID);
		if ($gift === null) {
			return null;
		}

		return [
			'product_id' => $gift->id,
			'name'       => $gift->name,
		];
	}
}