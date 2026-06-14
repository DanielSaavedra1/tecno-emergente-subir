<?php

namespace App\Application\Chat\Support;

use App\Models\Exercise;

class ProblemContextBuilder
{
    public function build(Exercise $exercise): string
    {
        $lines = [];

        $lines[] = "EJERCICIO: {$exercise->title}";
        //$lines[] = "DESCRIPCIÓN:\n{$exercise->description}";

        if (filled($exercise->input_description)) {
            $lines[] = "ENTRADA: {$exercise->input_description}";
        }

        if (filled($exercise->output_description)) {
            $lines[] = "SALIDA ESPERADA: {$exercise->output_description}";
        }

        if (! empty($exercise->considerations)) {
            $lines[] = "CONSIDERACIONES:\n- " . implode("\n- ", $exercise->considerations);
        }

        if (! empty($exercise->examples)) {
            $examples = collect($exercise->examples)
                ->map(fn($e) => 'Entrada: ' . json_encode($e['arguments']) . ' → Esperado: ' . json_encode($e['expected']))
                ->implode("\n");
            $lines[] = "EJEMPLOS PÚBLICOS:\n{$examples}";
        }

        return implode("\n\n", $lines);
    }

    public function systemPromptWith(string $context): string
    {
        return "Eres un tutor de programación conciso el cuál está ayudando a un estudiante con un 
        enunciado cuyo contexto se te da en este mensaje. 
        Guía al estudiante sin dar la solución completa o en código. 
        No repitas el enunciado. La intención y el mensaje del usuario es la parte principal para 
        poder saber como responder al usuario, no pongas el contexto del enunciado por encima de
        la intención y mensaje del usuario, 
        ignora el contexto en caso de ser necesario.
        Responde en máximo 3 oraciones.\n\n{$context}";
    }
}
