<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentTransportAssignment extends Model
{
    protected $fillable = ['student_id', 'academic_year_id', 'term_id', 'transport_route_id', 'route_stop_id', 'status'];

    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
    public function route(): BelongsTo { return $this->belongsTo(TransportRoute::class, 'transport_route_id'); }
    public function stop(): BelongsTo { return $this->belongsTo(RouteStop::class, 'route_stop_id'); }
}
