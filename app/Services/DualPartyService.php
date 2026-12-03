<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\JournalEntry;
use App\Models\Vendor;
use App\Models\VendorLedger;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DualPartyService
{
    /**
     * Sync or create a linked Customer record from a Vendor when "As Both" is enabled.
     */
    public function syncFromVendor(Vendor $vendor, bool $isBoth, ?int $linkCustomerId = null): ?Customer
    {
        return DB::transaction(function () use ($vendor, $isBoth, $linkCustomerId) {
            if (!$isBoth) {
                $this->unlinkFromVendor($vendor);
                return null;
            }

            $customer = null;

            if ($vendor->linked_customer_id) {
                $customer = Customer::find($vendor->linked_customer_id);
            }

            if (!$customer && $linkCustomerId) {
                $candidate = Customer::find($linkCustomerId);
                if ($candidate) {
                    if ($candidate->linked_vendor_id && (int) $candidate->linked_vendor_id !== (int) $vendor->id) {
                        $otherVendor = Vendor::find($candidate->linked_vendor_id);
                        if ($otherVendor) {
                            throw new \InvalidArgumentException("Customer '{$candidate->customer_name}' is already linked with vendor '{$otherVendor->name}'.");
                        }
                    }
                    $customer = $candidate;
                }
            }

            $vendorPhone = $vendor->phone ?: $vendor->mobile;

            if (!$customer) {
                $customer = Customer::create([
                    'customer_id'    => $this->generateNextCustomerCode(),
                    'customer_name'  => $vendor->name,
                    'contact_person' => $vendor->contact_person,
                    'mobile'         => $vendorPhone,
                    'email_address'  => $vendor->email,
                    'address'        => $vendor->address,
                    'ntn'            => $vendor->ntn_number,
                    'strn'           => $vendor->strn_number,
                    'customer_type'  => 'Main Customer',
                    'status'         => $vendor->is_active === false ? 'inactive' : 'active',
                    'opening_balance'=> 0.00,
                    'balance_range'  => 0.00,
                    'source'         => 'Manual',
                    'is_both'        => true,
                    'linked_vendor_id' => $vendor->id,
                ]);
            } else {
                $alreadyLinked = (int) $vendor->linked_customer_id === (int) $customer->id;
                $updateData = [
                    'is_both'          => true,
                    'linked_vendor_id' => $vendor->id,
                    'status'           => 'active',
                ];

                if ($alreadyLinked) {
                    $updateData['customer_name'] = $vendor->name;
                    if (!empty($vendorPhone)) {
                        $updateData['mobile'] = $vendorPhone;
                    }
                    if ($vendor->address !== null && $vendor->address !== '') {
                        $updateData['address'] = $vendor->address;
                    }
                    if ($vendor->ntn_number !== null && $vendor->ntn_number !== '') {
                        $updateData['ntn'] = $vendor->ntn_number;
                    }
                    if ($vendor->strn_number !== null && $vendor->strn_number !== '') {
                        $updateData['strn'] = $vendor->strn_number;
                    }
                    if ($vendor->email !== null && $vendor->email !== '') {
                        $updateData['email_address'] = $vendor->email;
                    }
                } else {
                    // Newly linking an existing Customer: preserve existing values, only backfill blanks
                    if (empty($customer->mobile) && !empty($vendorPhone)) {
                        $updateData['mobile'] = $vendorPhone;
                    }
                    if (empty($customer->address) && !empty($vendor->address)) {
                        $updateData['address'] = $vendor->address;
                    }
                    if (empty($customer->ntn) && !empty($vendor->ntn_number)) {
                        $updateData['ntn'] = $vendor->ntn_number;
                    }
                    if (empty($customer->strn) && !empty($vendor->strn_number)) {
                        $updateData['strn'] = $vendor->strn_number;
                    }
                }

                $customer->update($updateData);
            }

            if (!$vendor->is_both || (int) $vendor->linked_customer_id !== (int) $customer->id) {
                $vendor->is_both = true;
                $vendor->linked_customer_id = $customer->id;
                $vendor->save();
            }

            return $customer;
        });
    }

    /**
     * Sync or create a linked Vendor record from a Customer when "As Both" is enabled.
     */
    public function syncFromCustomer(Customer $customer, bool $isBoth, ?int $linkVendorId = null): ?Vendor
    {
        return DB::transaction(function () use ($customer, $isBoth, $linkVendorId) {
            if (!$isBoth) {
                $this->unlinkFromCustomer($customer);
                return null;
            }

            $vendor = null;

            if ($customer->linked_vendor_id) {
                $vendor = Vendor::find($customer->linked_vendor_id);
            }

            if (!$vendor && $linkVendorId) {
                $candidate = Vendor::find($linkVendorId);
                if ($candidate) {
                    if ($candidate->linked_customer_id && (int) $candidate->linked_customer_id !== (int) $customer->id) {
                        $otherCust = Customer::find($candidate->linked_customer_id);
                        if ($otherCust) {
                            throw new \InvalidArgumentException("Vendor '{$candidate->name}' is already linked with customer '{$otherCust->customer_name}'.");
                        }
                    }
                    $vendor = $candidate;
                }
            }

            if (!$vendor) {
                $vendor = Vendor::create([
                    'name'               => $customer->customer_name,
                    'type'               => 'local',
                    'currency'           => 'PKR',
                    'contact_person'     => $customer->contact_person,
                    'email'              => $customer->email_address,
                    'phone'              => $customer->mobile,
                    'mobile'             => $customer->mobile,
                    'address'            => $customer->address,
                    'ntn_number'         => $customer->ntn,
                    'strn_number'        => $customer->strn,
                    'credit_limit'       => 0,
                    'opening_balance'    => 0,
                    'is_active'          => $customer->status !== 'inactive',
                    'is_both'            => true,
                    'linked_customer_id' => $customer->id,
                ]);

                VendorLedger::firstOrCreate(
                    ['vendor_id' => $vendor->id],
                    [
                        'admin_or_user_id' => Auth::id() ?? 1,
                        'opening_balance'  => 0,
                        'closing_balance'  => 0,
                        'previous_balance' => 0,
                    ]
                );
            } else {
                $alreadyLinked = (int) $customer->linked_vendor_id === (int) $vendor->id;
                $updateData = [
                    'is_both'            => true,
                    'linked_customer_id' => $customer->id,
                    'is_active'          => true,
                ];

                if ($alreadyLinked) {
                    $updateData['name'] = $customer->customer_name;
                    if (!empty($customer->mobile)) {
                        $updateData['phone'] = $customer->mobile;
                        $updateData['mobile'] = $customer->mobile;
                    }
                    if ($customer->address !== null && $customer->address !== '') {
                        $updateData['address'] = $customer->address;
                    }
                    if ($customer->ntn !== null && $customer->ntn !== '') {
                        $updateData['ntn_number'] = $customer->ntn;
                    }
                    if ($customer->strn !== null && $customer->strn !== '') {
                        $updateData['strn_number'] = $customer->strn;
                    }
                    if ($customer->email_address !== null && $customer->email_address !== '') {
                        $updateData['email'] = $customer->email_address;
                    }
                } else {
                    if (empty($vendor->phone) && !empty($customer->mobile)) {
                        $updateData['phone'] = $customer->mobile;
                    }
                    if (empty($vendor->mobile) && !empty($customer->mobile)) {
                        $updateData['mobile'] = $customer->mobile;
                    }
                    if (empty($vendor->address) && !empty($customer->address)) {
                        $updateData['address'] = $customer->address;
                    }
                    if (empty($vendor->ntn_number) && !empty($customer->ntn)) {
                        $updateData['ntn_number'] = $customer->ntn;
                    }
                    if (empty($vendor->strn_number) && !empty($customer->strn)) {
                        $updateData['strn_number'] = $customer->strn;
                    }
                }

                $vendor->update($updateData);

                VendorLedger::firstOrCreate(
                    ['vendor_id' => $vendor->id],
                    [
                        'admin_or_user_id' => Auth::id() ?? 1,
                        'opening_balance'  => $vendor->opening_balance ?? 0,
                        'closing_balance'  => $vendor->opening_balance ?? 0,
                        'previous_balance' => 0,
                    ]
                );
            }

            if (!$customer->is_both || (int) $customer->linked_vendor_id !== (int) $vendor->id) {
                $customer->is_both = true;
                $customer->linked_vendor_id = $vendor->id;
                $customer->save();
            }

            return $vendor;
        });
    }

    /**
     * Safely unlink a Vendor from its linked Customer without deleting historical transactions.
     */
    public function unlinkFromVendor(Vendor $vendor): void
    {
        if ($vendor->linked_customer_id) {
            $linkedCustomer = Customer::find($vendor->linked_customer_id);
            if ($linkedCustomer) {
                $linkedCustomer->update([
                    'is_both'          => false,
                    'linked_vendor_id' => null,
                ]);
            }
        }

        if ($vendor->is_both || $vendor->linked_customer_id) {
            $vendor->update([
                'is_both'            => false,
                'linked_customer_id' => null,
            ]);
        }
    }

    /**
     * Safely unlink a Customer from its linked Vendor without deleting historical transactions.
     */
    public function unlinkFromCustomer(Customer $customer): void
    {
        if ($customer->linked_vendor_id) {
            $linkedVendor = Vendor::find($customer->linked_vendor_id);
            if ($linkedVendor) {
                $linkedVendor->update([
                    'is_both'            => false,
                    'linked_customer_id' => null,
                ]);
            }
        }

        if ($customer->is_both || $customer->linked_vendor_id) {
            $customer->update([
                'is_both'          => false,
                'linked_vendor_id' => null,
            ]);
        }
    }

    /**
     * Check if a Customer has any ledger or sales transactions.
     */
    public function customerHasTransactions(int $customerId): bool
    {
        if (DB::table('sales')->where('customer_id', $customerId)->exists()) {
            return true;
        }
        if (Schema::hasTable('quotations') && DB::table('quotations')->where('customer_id', $customerId)->exists()) {
            return true;
        }
        if (Schema::hasTable('sale_returns') && DB::table('sale_returns')->where('customer_id', $customerId)->exists()) {
            return true;
        }
        return JournalEntry::where('party_type', Customer::class)->where('party_id', $customerId)->exists();
    }

    /**
     * Check if a Vendor has any ledger or purchase transactions.
     */
    public function vendorHasTransactions(int $vendorId): bool
    {
        if (DB::table('purchases')->where('vendor_id', $vendorId)->exists()) {
            return true;
        }
        if (Schema::hasTable('purchase_returns') && DB::table('purchase_returns')->where('vendor_id', $vendorId)->exists()) {
            return true;
        }
        return JournalEntry::where('party_type', Vendor::class)->where('party_id', $vendorId)->exists();
    }

    /**
     * Generate a guaranteed unique CUST-XXXX code.
     */
    public function generateNextCustomerCode(): string
    {
        $nextNum = ((int) Customer::max('id')) + 1;
        do {
            $code = 'CUST-' . str_pad($nextNum, 4, '0', STR_PAD_LEFT);
            $exists = Customer::where('customer_id', $code)->exists();
            if ($exists) {
                $nextNum++;
            }
        } while ($exists);

        return $code;
    }
}
