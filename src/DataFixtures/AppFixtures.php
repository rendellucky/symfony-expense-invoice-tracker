<?php

namespace App\DataFixtures;

use App\Entity\Counterparty;
use App\Entity\Invoice;
use App\Entity\Payment;
use App\Enum\InvoiceStatus;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;

class AppFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create('en_US');

        $counterparties = [];
        for ($i = 0; $i < 10; $i++) {
            $counterparty = (new Counterparty())
                ->setName($faker->company())
                ->setTaxId($faker->numerify('##########'))
                ->setEmail($faker->companyEmail());

            $manager->persist($counterparty);
            $counterparties[] = $counterparty;
        }

        for ($i = 1; $i <= 30; $i++) {
            $counterparty = $faker->randomElement($counterparties);
            $issueDate = \DateTimeImmutable::createFromMutable(
                $faker->dateTimeBetween('-3 months', 'now')
            );
            $amount = number_format($faker->numberBetween(10000, 500000) / 100, 2, '.', '');
            $status = $faker->randomElement([
                InvoiceStatus::Draft,
                InvoiceStatus::Approved,
                InvoiceStatus::Paid,
            ]);

            $invoice = (new Invoice())
                ->setNumber(sprintf('INV/2026/%04d', $i))
                ->setAmount($amount)
                ->setCurrency('PLN')
                ->setIssueDate($issueDate)
                ->setDueDate($issueDate->modify('+14 days'))
                ->setCounterparty($counterparty)
                ->setStatus($status);

            $manager->persist($invoice);

            if ($status === InvoiceStatus::Paid) {
                $payment = (new Payment())
                    ->setAmount($amount)
                    ->setCurrency('PLN')
                    ->setPaidAt($issueDate->modify('+7 days'))
                    ->setReference('Payment for ' . $invoice->getNumber())
                    ->setCounterparty($counterparty)
                    ->setInvoice($invoice);

                $manager->persist($payment);
            }
        }

        $manager->flush();
    }
}
