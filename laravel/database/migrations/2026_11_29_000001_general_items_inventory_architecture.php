<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * General Items & Physical Church Inventory Architecture (additive & non-destructive).
 * - Preserves all existing items, borrowings, property_requests, categories, codes, and MZ-Seal data.
 * - Adds item_units, storage_locations, inventory_assets, stock_movements, borrowing_returns,
 *   fine_assessments, fine_payments, fine_adjustments, and granular RBAC permissions.
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. Item Units
        if (! Schema::hasTable('item_units')) {
            Schema::create('item_units', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name', 80);
                $table->string('name_en', 80)->nullable();
                $table->string('abbreviation', 20);
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
            $units = [
                ['ቁጥር', 'Piece', 'pcs', 1],
                ['ፓኬት', 'Pack', 'pkg', 2],
                ['ሳጥን', 'Box', 'box', 3],
                ['ሪም', 'Ream', 'ream', 4],
                ['ሴት', 'Set', 'set', 5],
                ['ጥንድ', 'Pair', 'pair', 6],
                ['ሊትር', 'Liter', 'L', 7],
                ['ሜትር', 'Meter', 'm', 8],
            ];
            foreach ($units as [$am, $en, $abbr, $ord]) {
                DB::table('item_units')->insert([
                    'name' => $am,
                    'name_en' => $en,
                    'abbreviation' => $abbr,
                    'sort_order' => $ord,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        // 2. Storage Locations
        if (! Schema::hasTable('storage_locations')) {
            Schema::create('storage_locations', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name', 120);
                $table->string('name_en', 120)->nullable();
                $table->string('code', 20)->unique();
                $table->unsignedInteger('department_id')->nullable()->index();
                $table->string('description', 500)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
            DB::table('storage_locations')->insert([
                'name' => 'ዋና መጋዘን',
                'name_en' => 'Main Store',
                'code' => 'MAIN',
                'description' => 'Default central church storage location',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // 3. Item Categories (subcategories + policy defaults)
        if (Schema::hasTable('item_categories')) {
            Schema::table('item_categories', function (Blueprint $table) {
                if (! Schema::hasColumn('item_categories', 'parent_key')) {
                    $table->string('parent_key', 40)->nullable()->index();
                }
                if (! Schema::hasColumn('item_categories', 'default_tracking_mode')) {
                    $table->string('default_tracking_mode', 20)->nullable();
                }
                if (! Schema::hasColumn('item_categories', 'is_borrowable')) {
                    $table->boolean('is_borrowable')->default(true);
                }
                if (! Schema::hasColumn('item_categories', 'is_issuable')) {
                    $table->boolean('is_issuable')->default(true);
                }
                if (! Schema::hasColumn('item_categories', 'is_consumable')) {
                    $table->boolean('is_consumable')->default(false);
                }
                if (! Schema::hasColumn('item_categories', 'requires_return')) {
                    $table->boolean('requires_return')->default(true);
                }
                if (! Schema::hasColumn('item_categories', 'requires_inspection')) {
                    $table->boolean('requires_inspection')->default(false);
                }
                if (! Schema::hasColumn('item_categories', 'requires_approval')) {
                    $table->boolean('requires_approval')->default(false);
                }
                if (! Schema::hasColumn('item_categories', 'fine_applicable')) {
                    $table->boolean('fine_applicable')->default(true);
                }
                if (! Schema::hasColumn('item_categories', 'fine_amount')) {
                    $table->decimal('fine_amount', 10, 2)->nullable();
                }
                if (! Schema::hasColumn('item_categories', 'fine_period')) {
                    $table->string('fine_period', 10)->nullable();
                }
                if (! Schema::hasColumn('item_categories', 'grace_days')) {
                    $table->integer('grace_days')->nullable();
                }
                if (! Schema::hasColumn('item_categories', 'max_fine_amount')) {
                    $table->decimal('max_fine_amount', 10, 2)->nullable();
                }
                if (! Schema::hasColumn('item_categories', 'max_days')) {
                    $table->integer('max_days')->nullable();
                }
                if (! Schema::hasColumn('item_categories', 'max_quantity')) {
                    $table->integer('max_quantity')->nullable();
                }
            });
        }

        // 4. Items table extensions (additive; never drops or alters existing values)
        if (Schema::hasTable('items')) {
            Schema::table('items', function (Blueprint $table) {
                if (! Schema::hasColumn('items', 'tracking_mode')) {
                    $table->string('tracking_mode', 20)->default('quantity');
                }
                if (! Schema::hasColumn('items', 'unit_id')) {
                    $table->unsignedInteger('unit_id')->nullable()->index();
                }
                if (! Schema::hasColumn('items', 'storage_location_id')) {
                    $table->unsignedInteger('storage_location_id')->nullable()->index();
                }
                if (! Schema::hasColumn('items', 'min_stock_level')) {
                    $table->integer('min_stock_level')->default(0);
                }
                if (! Schema::hasColumn('items', 'opening_quantity')) {
                    $table->integer('opening_quantity')->default(0);
                }
                if (! Schema::hasColumn('items', 'purchased_quantity')) {
                    $table->integer('purchased_quantity')->default(0);
                }
                if (! Schema::hasColumn('items', 'reserved_quantity')) {
                    $table->integer('reserved_quantity')->default(0);
                }
                if (! Schema::hasColumn('items', 'issued_quantity')) {
                    $table->integer('issued_quantity')->default(0);
                }
                if (! Schema::hasColumn('items', 'consumed_quantity')) {
                    $table->integer('consumed_quantity')->default(0);
                }
                if (! Schema::hasColumn('items', 'damaged_quantity')) {
                    $table->integer('damaged_quantity')->default(0);
                }
                if (! Schema::hasColumn('items', 'lost_quantity')) {
                    $table->integer('lost_quantity')->default(0);
                }
                if (! Schema::hasColumn('items', 'purchase_cost')) {
                    $table->decimal('purchase_cost', 12, 2)->nullable();
                }
                if (! Schema::hasColumn('items', 'replacement_cost')) {
                    $table->decimal('replacement_cost', 12, 2)->nullable();
                }
                if (! Schema::hasColumn('items', 'is_borrowable')) {
                    $table->boolean('is_borrowable')->default(true);
                }
                if (! Schema::hasColumn('items', 'is_issuable')) {
                    $table->boolean('is_issuable')->default(true);
                }
                if (! Schema::hasColumn('items', 'is_consumable')) {
                    $table->boolean('is_consumable')->default(false);
                }
                if (! Schema::hasColumn('items', 'requires_return')) {
                    $table->boolean('requires_return')->default(true);
                }
                if (! Schema::hasColumn('items', 'requires_inspection')) {
                    $table->boolean('requires_inspection')->default(false);
                }
                if (! Schema::hasColumn('items', 'requires_approval')) {
                    $table->boolean('requires_approval')->default(false);
                }
                if (! Schema::hasColumn('items', 'deposit_required')) {
                    $table->boolean('deposit_required')->default(false);
                }
                if (! Schema::hasColumn('items', 'deposit_amount')) {
                    $table->decimal('deposit_amount', 10, 2)->nullable();
                }
                if (! Schema::hasColumn('items', 'fine_applicable')) {
                    $table->boolean('fine_applicable')->default(true);
                }
                if (! Schema::hasColumn('items', 'fine_amount_override')) {
                    $table->decimal('fine_amount_override', 10, 2)->nullable();
                }
                if (! Schema::hasColumn('items', 'fine_period_override')) {
                    $table->string('fine_period_override', 10)->nullable();
                }
                if (! Schema::hasColumn('items', 'grace_days_override')) {
                    $table->integer('grace_days_override')->nullable();
                }
            });

            // Safe backfill of opening_quantity & issued_quantity for existing non-book items
            DB::table('items')
                ->where(function ($w) {
                    $w->whereNull('category')->orWhereNotIn('category', ['books', 'book', 'መጻሕፍት']);
                })
                ->where('opening_quantity', 0)
                ->where('quantity', '>', 0)
                ->update([
                    'opening_quantity' => DB::raw('quantity'),
                    'issued_quantity' => DB::raw('CASE WHEN quantity >= available_quantity THEN quantity - available_quantity ELSE 0 END'),
                ]);
        }

        // 5. Individually Tracked Assets
        if (! Schema::hasTable('inventory_assets')) {
            Schema::create('inventory_assets', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('item_id')->index();
                $table->string('asset_code', 60)->unique();
                $table->string('serial_number', 120)->nullable()->index();
                $table->string('condition', 100)->nullable();
                $table->date('acquisition_date')->nullable();
                $table->decimal('purchase_cost', 12, 2)->nullable();
                $table->unsignedInteger('storage_location_id')->nullable()->index();
                $table->unsignedInteger('department_id')->nullable()->index();
                $table->unsignedInteger('custodian_user_id')->nullable()->index();
                $table->string('status', 30)->default('available')->index();
                $table->text('notes')->nullable();
                $table->unsignedInteger('created_by')->nullable();
                $table->unsignedInteger('updated_by')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        // 6. Append-Only Stock Movement Ledger
        if (! Schema::hasTable('stock_movements')) {
            Schema::create('stock_movements', function (Blueprint $table) {
                $table->increments('id');
                $table->string('reference', 40)->index();
                $table->unsignedInteger('item_id')->index();
                $table->unsignedInteger('asset_id')->nullable()->index();
                $table->string('movement_type', 30)->index();
                $table->integer('quantity_delta');
                $table->integer('balance_after');
                $table->unsignedInteger('from_location_id')->nullable();
                $table->unsignedInteger('to_location_id')->nullable();
                $table->unsignedInteger('from_department_id')->nullable();
                $table->unsignedInteger('to_department_id')->nullable();
                $table->unsignedInteger('user_id')->nullable()->index();
                $table->string('reference_type', 50)->nullable();
                $table->unsignedInteger('reference_id')->nullable();
                $table->string('reason', 500);
                $table->text('notes')->nullable();
                $table->decimal('unit_cost', 12, 2)->nullable();
                $table->unsignedInteger('performed_by')->nullable();
                $table->unsignedInteger('approved_by')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        // 7. Borrowings extensions
        if (Schema::hasTable('borrowings')) {
            Schema::table('borrowings', function (Blueprint $table) {
                if (! Schema::hasColumn('borrowings', 'transaction_type')) {
                    $table->string('transaction_type', 20)->default('borrowing')->index();
                }
                if (! Schema::hasColumn('borrowings', 'department_id')) {
                    $table->unsignedInteger('department_id')->nullable()->index();
                }
                if (! Schema::hasColumn('borrowings', 'asset_id')) {
                    $table->unsignedInteger('asset_id')->nullable()->index();
                }
                if (! Schema::hasColumn('borrowings', 'damaged_quantity')) {
                    $table->unsignedInteger('damaged_quantity')->default(0);
                }
                if (! Schema::hasColumn('borrowings', 'missing_quantity')) {
                    $table->unsignedInteger('missing_quantity')->default(0);
                }
                if (! Schema::hasColumn('borrowings', 'lost_quantity')) {
                    $table->unsignedInteger('lost_quantity')->default(0);
                }
                if (! Schema::hasColumn('borrowings', 'reserved_at')) {
                    $table->dateTime('reserved_at')->nullable();
                }
                if (! Schema::hasColumn('borrowings', 'received_confirmed_at')) {
                    $table->dateTime('received_confirmed_at')->nullable();
                }
                if (! Schema::hasColumn('borrowings', 'received_confirmed_by')) {
                    $table->unsignedInteger('received_confirmed_by')->nullable();
                }
            });
        }

        // 8. Borrowing Returns (per-return inspection records)
        if (! Schema::hasTable('borrowing_returns')) {
            Schema::create('borrowing_returns', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('borrowing_id')->index();
                $table->unsignedInteger('asset_id')->nullable()->index();
                $table->date('returned_on');
                $table->unsignedInteger('quantity_good')->default(0);
                $table->unsignedInteger('quantity_damaged')->default(0);
                $table->unsignedInteger('quantity_missing')->default(0);
                $table->unsignedInteger('quantity_lost')->default(0);
                $table->string('condition_label', 100);
                $table->string('return_status', 30);
                $table->text('damage_description')->nullable();
                $table->text('evidence_paths')->nullable();
                $table->text('assessment_notes')->nullable();
                $table->unsignedInteger('assessed_by')->nullable();
                $table->unsignedInteger('received_by')->nullable();
                $table->dateTime('assessed_at')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        // 9. Fine Assessments, Payments & Adjustments
        if (! Schema::hasTable('fine_assessments')) {
            Schema::create('fine_assessments', function (Blueprint $table) {
                $table->increments('id');
                $table->string('reference', 40)->unique();
                $table->unsignedInteger('borrowing_id')->nullable()->index();
                $table->unsignedInteger('borrowing_return_id')->nullable()->index();
                $table->unsignedInteger('property_request_id')->nullable()->index();
                $table->unsignedInteger('user_id')->index();
                $table->unsignedInteger('item_id')->nullable()->index();
                $table->unsignedInteger('asset_id')->nullable()->index();
                $table->string('fine_type', 30)->index(); // overdue, damage, missing_parts, loss_replacement, other
                $table->decimal('original_amount', 10, 2);
                $table->decimal('adjusted_amount', 10, 2);
                $table->decimal('waived_amount', 10, 2)->default(0);
                $table->decimal('paid_amount', 10, 2)->default(0);
                $table->string('currency', 8)->default('ETB');
                $table->string('status', 30)->default('assessed')->index();
                $table->text('reason')->nullable();
                $table->unsignedInteger('assessed_by')->nullable();
                $table->dateTime('assessed_at')->nullable();
                $table->unsignedInteger('approved_by')->nullable();
                $table->dateTime('approved_at')->nullable();
                $table->text('dispute_reason')->nullable();
                $table->dateTime('disputed_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('fine_payments')) {
            Schema::create('fine_payments', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('fine_assessment_id')->index();
                $table->string('reference', 40)->unique();
                $table->decimal('amount', 10, 2);
                $table->string('payment_method', 30)->default('cash'); // cash, bank_transfer, other
                $table->string('receipt_reference', 100)->nullable();
                $table->date('paid_on');
                $table->unsignedInteger('recorded_by')->nullable();
                $table->text('notes')->nullable();
                $table->boolean('is_reversed')->default(false);
                $table->unsignedInteger('reversed_by')->nullable();
                $table->dateTime('reversed_at')->nullable();
                $table->text('reversal_reason')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (! Schema::hasTable('fine_adjustments')) {
            Schema::create('fine_adjustments', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('fine_assessment_id')->index();
                $table->string('action', 30); // assess, approve, adjust, waive, dispute, resolve_dispute, reverse
                $table->decimal('previous_amount', 10, 2)->nullable();
                $table->decimal('new_amount', 10, 2)->nullable();
                $table->string('previous_status', 30)->nullable();
                $table->string('new_status', 30)->nullable();
                $table->text('reason');
                $table->unsignedInteger('actor_id')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        // 10. Granular Permissions (additive & backward-compatible)
        if (Schema::hasTable('permissions')) {
            $newPerms = [
                ['items.view', 'inventory', 'View general items and inventory'],
                ['item_categories.manage', 'inventory', 'Manage item categories, units, and locations'],
                ['assets.manage', 'inventory', 'Register, assign, repair, and retire individual assets'],
                ['stock.view', 'inventory', 'View stock levels and movement ledger'],
                ['stock.receive', 'inventory', 'Record stock purchases, donations, and receipts'],
                ['stock.adjust', 'inventory', 'Perform authorized stock adjustments and write-offs'],
                ['stock.transfer', 'inventory', 'Transfer inventory between locations or departments'],
                ['stock.record_loss', 'inventory', 'Record damaged and lost inventory'],
                ['borrowing.request', 'inventory', 'Submit borrowing requests'],
                ['borrowing.return', 'inventory', 'Process borrowing returns and inspections'],
                ['fines.view', 'inventory', 'View fine assessments and payment history'],
                ['fines.assess', 'inventory', 'Assess damage, missing parts, and replacement fines'],
                ['fines.approve', 'inventory', 'Approve assessed fines'],
                ['fines.record_payment', 'inventory', 'Record manual fine payments'],
                ['fines.waive', 'inventory', 'Waive or adjust fines'],
            ];
            foreach ($newPerms as [$key, $group, $desc]) {
                if (! DB::table('permissions')->where('key', $key)->exists()) {
                    DB::table('permissions')->insert([
                        'key' => $key,
                        'group_key' => $group,
                        'description' => $desc,
                    ]);
                }
            }

            // Backward compatibility: grant new granular permissions to roles holding the legacy coarse permissions
            if (Schema::hasTable('role_permissions')) {
                $grantMap = [
                    'items.manage' => ['items.view', 'item_categories.manage', 'assets.manage', 'stock.view', 'stock.receive', 'stock.adjust', 'stock.transfer', 'stock.record_loss'],
                    'borrowing.manage' => ['items.view', 'stock.view', 'borrowing.request', 'borrowing.return'],
                    'fines.manage' => ['fines.view', 'fines.assess', 'fines.approve', 'fines.record_payment', 'fines.waive'],
                ];
                foreach ($grantMap as $legacyKey => $derivedKeys) {
                    $legacyPid = DB::table('permissions')->where('key', $legacyKey)->value('id');
                    if (! $legacyPid) continue;
                    $roleIds = DB::table('role_permissions')->where('permission_id', $legacyPid)->pluck('role_id')->all();
                    foreach ($derivedKeys as $dk) {
                        $dpid = DB::table('permissions')->where('key', $dk)->value('id');
                        if (! $dpid) continue;
                        foreach ($roleIds as $rid) {
                            DB::table('role_permissions')->insertOrIgnore(['role_id' => $rid, 'permission_id' => $dpid]);
                        }
                    }
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('fine_adjustments');
        Schema::dropIfExists('fine_payments');
        Schema::dropIfExists('fine_assessments');
        Schema::dropIfExists('borrowing_returns');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('inventory_assets');
        Schema::dropIfExists('storage_locations');
        Schema::dropIfExists('item_units');
    }
};
