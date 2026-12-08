@csrf
@php($valor = fn (string $campo, $actual = null) => is_array($v = old($campo, $actual)) ? '' : $v)
<label for="titulo">Nombre</label>
<input id="titulo" type="text" name="titulo" value="{{ $valor('titulo', $tarea?->titulo) }}">
@error('titulo') <div class="error">{{ $message }}</div> @enderror

<label for="descripcion">Descripción (opcional)</label>
<textarea id="descripcion" name="descripcion" rows="3">{{ $valor('descripcion', $tarea?->descripcion) }}</textarea>
@error('descripcion') <div class="error">{{ $message }}</div> @enderror

<label for="estado">Estado</label>
<select id="estado" name="estado">
    @foreach (\App\Models\Tarea::ESTADOS as $clave => $etiqueta)
        <option value="{{ $clave }}" @selected($valor('estado', $tarea?->estado ?? 'pendiente') === $clave)>{{ $etiqueta }}</option>
    @endforeach
</select>
@error('estado') <div class="error">{{ $message }}</div> @enderror

<label for="fecha_inicio">Fecha de inicio</label>
<input id="fecha_inicio" type="date" name="fecha_inicio" value="{{ $valor('fecha_inicio', $tarea?->fecha_inicio?->format('Y-m-d')) }}">
@error('fecha_inicio') <div class="error">{{ $message }}</div> @enderror

<label for="fecha_limite">Fecha de fin</label>
<input id="fecha_limite" type="date" name="fecha_limite" value="{{ $valor('fecha_limite', $tarea?->fecha_limite?->format('Y-m-d')) }}">
@error('fecha_limite') <div class="error">{{ $message }}</div> @enderror
