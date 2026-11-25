<time datetime="{{ $deadline->toIso8601String() }}">{{ $deadline->setTimezone('Asia/Bangkok')->locale('th')->isoFormat('D MMM YYYY [เวลา] HH:mm') }} น.</time>
