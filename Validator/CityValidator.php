<?php declare(strict_types=1);

namespace LokiCheckout\LoosenCityValidator\Validator;

use Magento\Customer\Model\Validator\City as OriginalCityValidator;

class CityValidator extends OriginalCityValidator
{
    public function __construct(
        private string $regex = '/^[\p{L}\p{M}\d \-\'’.,&()\/]+$/u',
        private int $maximumLength = 100,
    ) {
    }

    public function isValid($customer)
    {
        if (!$this->isValidCity((string)$customer->getCity())) {
            parent::_addMessages([
                [
                    'city' => (string)__(
                        'Invalid City. Please use letters, numbers, spaces and the following characters: %1',
                        "- ' ’ . , & ( ) /"
                    ),
                ],
            ]);
        }

        return count($this->_messages) == 0;
    }

    private function isValidCity(string $cityValue): bool
    {
        if ($cityValue === '') {
            return true;
        }

        if (mb_strlen($cityValue, 'UTF-8') > $this->maximumLength) {
            return false;
        }

        return preg_match($this->regex, $cityValue) === 1;
    }
}
