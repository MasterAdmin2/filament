<?php

	namespace App\Models;

	use Exception;
	use Illuminate\Database\Eloquent\Model;
	use Illuminate\Database\Eloquent\Relations\BelongsTo;
	use Illuminate\Database\Eloquent\SoftDeletes;

	class WalletTransaction extends Model
	{
		use SoftDeletes;

		protected $fillable = [
			'wallet_id',
			'amount',
			'type',
			'description',
			'pdf_path',
		];

		protected $casts = [
			'amount' => 'float',
		];

		/*
		|--------------------------------------------------------------------------
		| Relationships
		|--------------------------------------------------------------------------
		*/

		protected static function booted () : void
		{
			static ::creating ( function ( WalletTransaction $transaction ) {
				if ( ! $transaction -> wallet ) {
					throw new Exception( 'Wallet not associated with transaction.' );
				}
			} );
		}

		/*
		|--------------------------------------------------------------------------
		| Model Events
		|--------------------------------------------------------------------------
		*/

		public function wallet () : BelongsTo
		{
			return $this -> belongsTo ( Wallet::class );
		}

		/*
		|--------------------------------------------------------------------------
		| Accessors
		|--------------------------------------------------------------------------
		*/

		public function getBalanceAfterAttribute () : float
		{
			return self ::where ( 'wallet_id', $this -> wallet_id )
				-> where ( 'created_at', '<=', $this -> created_at )
				-> orderBy ( 'created_at' )
				-> get ()
				-> reduce ( fn ( $carry, $transaction ) => $carry + ( $transaction -> type === 'credit' ? $transaction -> amount :
						- $transaction -> amount ),
					0,
				);
		}

		public function getNameAttribute () : ?string
		{
			return $this -> wallet ?-> user ?-> name;
		}
	}
