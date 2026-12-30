<?php

declare(strict_types=1);

/*
 * This file is part of the Thelia package.
 * http://www.thelia.net
 *
 * (c) OpenStudio <info@thelia.net>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace EasyCustomerManager\Service;

use Propel\Runtime\ActiveQuery\ModelCriteria;
use Thelia\Domain\Sales\Service\PortfolioResolver;

/**
 * The customers the administrator of the request may see. Thelia 3.5 bounds a sales representative to
 * their portfolio; an older core has no portfolio: the resolver is then not injected and nothing is restricted.
 */
class CustomerPortfolio
{
    public function __construct(private readonly ?PortfolioResolver $resolver = null)
    {
    }

    public function reaches(int $customerId): bool
    {
        return null === $this->resolver || $this->resolver->reaches($customerId);
    }

    /**
     * @param string $customerIdColumn a fully qualified column holding a customer id, e.g. OrderTableMap::COL_CUSTOMER_ID
     */
    public function restrict(ModelCriteria $query, string $customerIdColumn): void
    {
        $this->resolver?->restrictQuery($query, $customerIdColumn);
    }
}
