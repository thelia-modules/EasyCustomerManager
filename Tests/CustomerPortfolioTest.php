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

namespace EasyCustomerManager\Tests;

use Symfony\Component\HttpFoundation\Request;
use Thelia\Core\HttpFoundation\Session\Session;
use Thelia\Core\Security\AccessManager;
use Thelia\Core\Security\Resource\AdminResources;
use Thelia\Domain\Sales\Service\PortfolioResolver;
use Thelia\Model\Customer;
use Thelia\Model\CustomerQuery;
use Thelia\Model\SalesRepPortfolio;

/**
 * A sales representative (Thelia 3.5) lists and deletes the customers of their portfolio only.
 */
final class CustomerPortfolioTest extends EasyCustomerTestCase
{
    private Customer $mine;

    private Customer $other;

    private Session $session;

    protected function setUp(): void
    {
        parent::setUp();

        if (!class_exists(PortfolioResolver::class)) {
            self::markTestSkipped('Sales representative portfolios need Thelia 3.5.');
        }

        $this->mine = $this->customer('Portfoliomine');
        $this->other = $this->customer('Portfolioother');

        $representative = $this->fixtures->restrictedAdmin([AdminResources::CUSTOMER => [AccessManager::VIEW, AccessManager::DELETE]]);
        $representative->setIsSalesRep(1)->save($this->getPropelConnection());
        (new SalesRepPortfolio())->setAdminId($representative->getId())->setCustomerId($this->mine->getId())->save($this->getPropelConnection());

        $this->session = $this->adminSession($representative);
    }

    public function testTheListShowsTheCustomersOfThePortfolioOnly(): void
    {
        $request = Request::create('/admin/easy-customer-manager?search=Portfolio', 'GET');
        $request->setSession($this->session);
        $content = (string) $this->handleAsMainRequest($request)->getContent();

        self::assertStringContainsString('Portfoliomine', $content);
        self::assertStringNotContainsString('Portfolioother', $content);
    }

    public function testOnlyTheCustomersOfThePortfolioAreDeleted(): void
    {
        $request = Request::create('/admin/easy-customer-manager/delete-selected', 'POST', [
            'customer_ids' => [$this->mine->getId(), $this->other->getId()],
            '_token' => $this->tokenFor($this->session),
        ]);
        $request->setSession($this->session);

        self::assertSame(302, $this->handleAsMainRequest($request)->getStatusCode());
        self::assertNull(CustomerQuery::create()->findPk($this->mine->getId()));
        self::assertNotNull(CustomerQuery::create()->findPk($this->other->getId()));
    }
}
