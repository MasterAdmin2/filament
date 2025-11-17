<?php

	namespace App\Models;

	use Illuminate\Database\Eloquent\Model;
	use Illuminate\Database\Eloquent\Relations\BelongsTo;
	use Illuminate\Database\Eloquent\Relations\HasMany;
	use Illuminate\Database\Eloquent\SoftDeletes;
	use InvalidArgumentException;

	class Wallet extends Model
	{
		use SoftDeletes;

		protected $fillable = [
			'user_id',
			'balance',
		];

		protected $casts = [
			'balance' => 'float',
		];

		public function user () : BelongsTo
		{
			return $this -> belongsTo ( User::class );
		}

		public function credit ( float $amount = 0, ?string $description = null, ?string $pdfPath = null ) : WalletTransaction
		{
			if ( $amount <= 0 ) {
				throw new InvalidArgumentException( 'Credit amount must be greater than zero.' );
			}

			return $this -> createTransaction ( 'credit', $amount, $description, $pdfPath );
		}

		protected function createTransaction ( string $type, float $amount, ?string $description = null, ?string $pdfPath = null ) : WalletTransaction
		{
			$transaction = $this -> walletTransactions () -> create ( [
				'type' => $type,
				'amount' => $amount,
				'description' => $description,
				'pdf_path' => $pdfPath,
			] );

			$this -> updateBalance ( $transaction );

			return $transaction;
		}

		public function walletTransactions () : HasMany
		{
			return $this -> hasMany ( WalletTransaction::class );
		}

		protected function updateBalance ( WalletTransaction $transaction ) : void
		{
			$method = $transaction -> type === 'credit' ? 'increment' : 'decrement';
			$this->{$method}( 'balance', $transaction -> amount );
		}

		public function debit ( float $amount = 0, ?string $description = null, ?string $pdfPath = null ) : WalletTransaction
		{
			if ( $amount <= 0 ) {
				throw new InvalidArgumentException( 'Debit amount must be greater than zero.' );
			}

			if ( $this -> balance < $amount ) {
				throw new \Exception( 'Insufficient balance.' );
			}

			return $this -> createTransaction ( 'debit', $amount, $description, $pdfPath );
		}

		public function getNameAttribute () : ?string
		{
			return $this -> user ?-> name;
		}
	}
