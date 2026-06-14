<?php

namespace Database\Seeders;

use App\Models\Exercise;
use App\Models\LearningLevel;
use App\Models\LearningTopic;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class LearningSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $currentLevelSlugs = [];

        foreach ($this->curriculum() as $levelAttributes) {
            $currentLevelSlugs[] = $levelAttributes['slug'];

            $level = LearningLevel::query()->updateOrCreate(
                ['position' => $levelAttributes['position']],
                [
                    'name' => $levelAttributes['name'],
                    'title' => $levelAttributes['title'],
                    'description' => $levelAttributes['description'],
                    'slug' => $levelAttributes['slug'],
                    'is_active' => true,
                ],
            );

            $currentTopicSlugs = [];

            foreach ($levelAttributes['topics'] as $topicAttributes) {
                $currentTopicSlugs[] = $topicAttributes['slug'];

                $topic = LearningTopic::query()->updateOrCreate(
                    [
                        'learning_level_id' => $level->id,
                        'slug' => $topicAttributes['slug'],
                    ],
                    [
                        'name' => $topicAttributes['name'],
                        'description' => $topicAttributes['description'],
                        'position' => $topicAttributes['position'],
                        'is_active' => true,
                    ],
                );

                $currentExerciseSlugs = [];

                foreach ($topicAttributes['exercises'] as $exerciseAttributes) {
                    $exerciseSlug = $exerciseAttributes['slug'] ?? Str::slug($exerciseAttributes['title']);
                    $currentExerciseSlugs[] = $exerciseSlug;

                    Exercise::query()->updateOrCreate(
                        [
                            'slug' => $exerciseSlug,
                        ],
                        [
                            'learning_topic_id' => $topic->id,
                            'number' => $exerciseAttributes['number'],
                            'title' => $exerciseAttributes['title'],
                            'description' => $exerciseAttributes['description'],
                            'exercise_type' => $exerciseAttributes['exercise_type'],
                            'function_name' => $exerciseAttributes['function_name'],
                            'input_description' => $exerciseAttributes['input_description'],
                            'output_description' => $exerciseAttributes['output_description'],
                            'examples' => $exerciseAttributes['examples'],
                            'considerations' => $exerciseAttributes['considerations'],
                            'starter_code' => $exerciseAttributes['starter_code'],
                            'test_cases' => $exerciseAttributes['test_cases'],
                            'difficulty' => $exerciseAttributes['difficulty'],
                            'position' => $exerciseAttributes['position'],
                            'is_active' => true,
                        ],
                    );
                }

                Exercise::query()
                    ->where('learning_topic_id', $topic->id)
                    ->whereNotIn('slug', $currentExerciseSlugs)
                    ->update(['is_active' => false]);
            }

            LearningTopic::query()
                ->where('learning_level_id', $level->id)
                ->whereNotIn('slug', $currentTopicSlugs)
                ->update(['is_active' => false]);

            Exercise::query()
                ->whereHas('topic', fn ($query) => $query
                    ->where('learning_level_id', $level->id)
                    ->whereNotIn('slug', $currentTopicSlugs))
                ->update(['is_active' => false]);
        }

        LearningLevel::query()
            ->whereNotIn('slug', $currentLevelSlugs)
            ->update(['is_active' => false]);

        LearningTopic::query()
            ->whereHas('level', fn ($query) => $query->whereNotIn('slug', $currentLevelSlugs))
            ->update(['is_active' => false]);

        Exercise::query()
            ->whereHas('topic.level', fn ($query) => $query->whereNotIn('slug', $currentLevelSlugs))
            ->update(['is_active' => false]);
    }

    /**
     * @return array<int, array{
     *     name: string,
     *     slug: string,
     *     title: string,
     *     description: string,
     *     position: int,
     *     topics: array<int, array{
     *         name: string,
     *         slug: string,
     *         description: string,
     *         position: int,
     *         exercises: array<int, array{
     *             number: string,
     *             title: string,
     *             description: string,
     *             exercise_type: string,
     *             function_name: string,
     *             input_description: string,
     *             output_description: string,
     *             examples: array<int, array{arguments: array<int, mixed>, expected: mixed}>,
     *             considerations: array<int, string>,
     *             starter_code: string,
     *             test_cases: array<int, array{arguments: array<int, mixed>, expected: mixed, is_public: bool, tolerance?: float}>,
     *             difficulty: string,
     *             position: int
     *         }>
     *     }>
     * }>
     */
    private function curriculum(): array
    {
        return [
            [
                'name' => 'Tema 1',
                'slug' => 'tema-1',
                'title' => 'Condicionales',
                'description' => 'Primeros ejercicios para practicar salidas de texto en Python.',
                'position' => 1,
                'topics' => [
                    [
                        'name' => 'Condicionales',
                        'slug' => 'condicionales',
                        'description' => 'Ejercicios introductorios con funciones y decisiones simples.',
                        'position' => 1,
                        'exercises' => [
                            $this->exercise('01', 'Hola mundo', $this->holaMundoDescription(), 'hola_mundo', "def hola_mundo(n):\n    return None\n", [
                                ['arguments' => [1], 'expected' => 'Hola mundo.', 'is_public' => true],
                                ['arguments' => [0], 'expected' => '', 'is_public' => false],
                                ['arguments' => [-3], 'expected' => '', 'is_public' => false],
                                ['arguments' => [5], 'expected' => 'Hola mundo.', 'is_public' => false],
                            ], 1, [
                                'output_description' => 'La función debe retornar "Hola mundo." si n es mayor que 0, y una cadena vacía en caso contrario.',
                                'considerations' => [
                                    'Usá una condición para decidir si corresponde saludar.',
                                    'No uses print(); retorná el texto desde la función.',
                                ],
                            ]),
                            $this->exercise('02', 'Velocidad = desplazamiento / tiempo', $this->cinematicaDescription(), 'calcular_cinematica', "def calcular_cinematica(desplazamiento, tiempo, velocidad):\n    return None\n", [
                                ['arguments' => [32, 4, null], 'expected' => 'V=8', 'is_public' => true],
                                ['arguments' => [null, 4, 8], 'expected' => 'D=32', 'is_public' => false],
                                ['arguments' => [32, null, 8], 'expected' => 'T=4', 'is_public' => false],
                            ], 2, [
                                'input_description' => 'La función recibirá desplazamiento, tiempo y velocidad como números. Uno de los tres valores será None y debe calcularse. No uses input() dentro de la función.',
                                'output_description' => 'La función debe retornar el dato faltante con el formato V=valor, D=valor o T=valor.',
                                'considerations' => [
                                    'Usá condiciones para detectar cuál de los tres valores es None.',
                                    'No hace falta leer ni separar textos como D=32 o T=4.',
                                    'No uses print(); retorná el texto desde la función.',
                                ],
                            ]),
                            $this->exercise('03', 'Fin de mes', $this->finDeMesDescription(), 'fin_de_mes', "def fin_de_mes(saldo_inicial, cambio_estimado):\n    return None\n", [
                                ['arguments' => [100, -10], 'expected' => 'SI', 'is_public' => true],
                                ['arguments' => [-10, -100], 'expected' => 'NO', 'is_public' => true],
                                ['arguments' => [-10, 100], 'expected' => 'SI', 'is_public' => true],
                                ['arguments' => [100, -1000], 'expected' => 'NO', 'is_public' => true],
                                ['arguments' => [0, 0], 'expected' => 'SI', 'is_public' => false],
                                ['arguments' => [-10000, 10000], 'expected' => 'SI', 'is_public' => false],
                                ['arguments' => [9999, -10000], 'expected' => 'NO', 'is_public' => false],
                            ], 3, [
                                'input_description' => 'La función recibirá dos enteros: saldo_inicial y cambio_estimado. No uses input() dentro de la función.',
                                'output_description' => 'La función debe retornar "SI" si saldo_inicial + cambio_estimado es mayor o igual que 0, y "NO" en otro caso.',
                                'considerations' => [
                                    '-10000 ≤ saldo_inicial, cambio_estimado ≤ 10000',
                                    'No uses print(); retorná exactamente "SI" o "NO".',
                                ],
                            ]),
                            $this->exercise('04', 'Ventas', $this->ventasDescription(), 'ventas_semana', "def ventas_semana(martes, miercoles, jueves, viernes, sabado, domingo):\n    return None\n", [
                                ['arguments' => [185.50, 250.36, 163.45, 535.20, 950.22, 450.38], 'expected' => 'SABADO JUEVES SI', 'is_public' => true],
                                ['arguments' => [10.0, 20.0, 30.0, 40.0, 50.0, 60.0], 'expected' => 'DOMINGO MARTES SI', 'is_public' => false],
                                ['arguments' => [100.0, 100.0, 50.0, 50.0, 25.0, 25.0], 'expected' => 'EMPATE EMPATE NO', 'is_public' => false],
                                ['arguments' => [30.0, 20.0, 10.0, 40.0, 50.0, 25.0], 'expected' => 'SABADO JUEVES NO', 'is_public' => false],
                            ], 4, [
                                'input_description' => 'La función recibirá seis números: martes, miercoles, jueves, viernes, sabado y domingo. No uses input() dentro de la función.',
                                'output_description' => 'La función debe retornar tres palabras separadas por espacios: día de más ventas, día de menos ventas y "SI" si el domingo supera la media semanal o "NO" en caso contrario.',
                                'considerations' => [
                                    'Si hay empate en el máximo o en el mínimo, usá EMPATE para ese valor.',
                                    'Los días llegan como parámetros separados para que puedas compararlos directamente.',
                                    'No uses print(); retorná el texto desde la función.',
                                ],
                            ]),
                            $this->exercise('05', 'En campos de fútbol', $this->camposDeFutbolDescription(), 'campos_de_futbol', "def campos_de_futbol(superficie, estimacion):\n    return None\n", [
                                ['arguments' => [10, 1], 'expected' => 'NO', 'is_public' => true],
                                ['arguments' => [10000, 2], 'expected' => 'SI', 'is_public' => true],
                                ['arguments' => [10000, 3], 'expected' => 'NO', 'is_public' => true],
                                ['arguments' => [11000, 1], 'expected' => 'NO', 'is_public' => true],
                                ['arguments' => [4050, 1], 'expected' => 'SI', 'is_public' => false],
                                ['arguments' => [10800, 1], 'expected' => 'SI', 'is_public' => false],
                                ['arguments' => [100000, 10], 'expected' => 'SI', 'is_public' => false],
                            ], 5, [
                                'input_description' => 'La función recibirá dos enteros positivos: superficie en metros cuadrados y estimacion en campos de fútbol. No uses input() dentro de la función.',
                                'output_description' => 'La función debe retornar "SI" si existe un campo de fútbol legal que haga correcta la estimación, y "NO" en caso contrario.',
                                'considerations' => [
                                    'Un campo legal mide entre 90 y 120 metros de largo, y entre 45 y 90 metros de ancho.',
                                    'Por lo tanto, cada campo puede tener entre 4050 y 10800 metros cuadrados, inclusive.',
                                    '1 ≤ superficie, estimacion ≤ 100000',
                                    'No uses print(); retorná exactamente "SI" o "NO".',
                                ],
                            ]),
                        ],
                    ],
                ],
            ],
            [
                'name' => 'Tema 2',
                'slug' => 'tema-2',
                'title' => 'Bucles',
                'description' => 'Ejercicios para practicar repeticion, acumuladores y contadores.',
                'position' => 2,
                'topics' => [
                    [
                        'name' => 'Bucles',
                        'slug' => 'bucles',
                        'description' => 'Uso inicial de iteración y acumulación.',
                        'position' => 1,
                        'exercises' => [
                            $this->exercise('01', '¡Me caso!', $this->meCasoDescription(), 'coste_boda', "def coste_boda(gastos):\n    return None\n", [
                                ['arguments' => [[100, 200, 100, 200]], 'expected' => 600, 'is_public' => true],
                                ['arguments' => [[50, 25]], 'expected' => 75, 'is_public' => true],
                                ['arguments' => [[999999999]], 'expected' => 999999999, 'is_public' => false],
                                ['arguments' => [[1, 2, 3, 4, 5]], 'expected' => 15, 'is_public' => false],
                            ], 1, [
                                'input_description' => 'La función recibirá una lista de enteros positivos con los gastos de una boda. No uses input() dentro de la función.',
                                'output_description' => 'La función debe retornar el coste total de la boda, es decir, la suma de todos los gastos.',
                                'considerations' => [
                                    'La lista tendrá como mucho 50.000 gastos.',
                                    'La suma total será menor que 10^9.',
                                    'Usá un bucle y un acumulador para calcular el total.',
                                    'No uses print(); retorná el número total.',
                                ],
                            ]),
                            $this->exercise('02', 'Suma de dígitos', $this->sumaDeDigitosDescription(), 'suma_digitos', "def suma_digitos(n):\n    return None\n", [
                                ['arguments' => [123], 'expected' => 6, 'is_public' => true],
                                ['arguments' => [7], 'expected' => 7, 'is_public' => true],
                                ['arguments' => [99999], 'expected' => 45, 'is_public' => false],
                                ['arguments' => [1000], 'expected' => 1, 'is_public' => false],
                                ['arguments' => [50505], 'expected' => 15, 'is_public' => false],
                            ], 2, [
                                'input_description' => 'La función recibirá un entero positivo n. No uses input() dentro de la función.',
                                'output_description' => 'La función debe retornar la suma de todos los dígitos de n.',
                                'considerations' => [
                                    '1 ≤ n ≤ 100000',
                                    'Usá un bucle while o for para extraer cada dígito.',
                                    'Podés usar el operador módulo (%) y la división entera (//).',
                                    'No uses print(); retorná el número total.',
                                ],
                            ]),
                            $this->exercise('03', '¿Es perfecto?', $this->numeroPerfectoDescription(), 'es_perfecto', "def es_perfecto(n):\n    return None\n", [
                                ['arguments' => [6], 'expected' => 'SI', 'is_public' => true],
                                ['arguments' => [28], 'expected' => 'SI', 'is_public' => true],
                                ['arguments' => [12], 'expected' => 'NO', 'is_public' => false],
                                ['arguments' => [496], 'expected' => 'SI', 'is_public' => false],
                                ['arguments' => [100], 'expected' => 'NO', 'is_public' => false],
                            ], 3, [
                                'input_description' => 'La función recibirá un entero positivo n. No uses input() dentro de la función.',
                                'output_description' => 'La función debe retornar "SI" si n es un número perfecto, y "NO" en caso contrario.',
                                'considerations' => [
                                    'Un número perfecto es igual a la suma de sus divisores propios (excluyendo el propio número).',
                                    '1 ≤ n ≤ 10000',
                                    'Recoré todos los números desde 1 hasta n/2 buscando divisores.',
                                    'No uses print(); retorná exactamente "SI" o "NO".',
                                ],
                            ]),
                            $this->exercise('04', 'Factorial', $this->factorialDescription(), 'factorial', "def factorial(n):\n    return None\n", [
                                ['arguments' => [5], 'expected' => 120, 'is_public' => true],
                                ['arguments' => [0], 'expected' => 1, 'is_public' => true],
                                ['arguments' => [1], 'expected' => 1, 'is_public' => false],
                                ['arguments' => [10], 'expected' => 3628800, 'is_public' => false],
                                ['arguments' => [7], 'expected' => 5040, 'is_public' => false],
                            ], 4, [
                                'input_description' => 'La función recibirá un entero no negativo n. No uses input() dentro de la función.',
                                'output_description' => 'La función debe retornar el factorial de n (n!).',
                                'considerations' => [
                                    '0 ≤ n ≤ 20',
                                    'Por definición, 0! = 1.',
                                    'Usá un bucle for o while para multiplicar los números consecutivos.',
                                    'No uses print(); retorná el número resultante.',
                                ],
                            ]),
                            $this->exercise('05', 'Fibonacci', $this->fibonacciDescription(), 'fibonacci', "def fibonacci(n):\n    return None\n", [
                                ['arguments' => [0], 'expected' => 0, 'is_public' => true],
                                ['arguments' => [1], 'expected' => 1, 'is_public' => true],
                                ['arguments' => [2], 'expected' => 1, 'is_public' => false],
                                ['arguments' => [10], 'expected' => 55, 'is_public' => false],
                                ['arguments' => [15], 'expected' => 610, 'is_public' => false],
                            ], 5, [
                                'input_description' => 'La función recibirá un entero no negativo n. No uses input() dentro de la función.',
                                'output_description' => 'La función debe retornar el n-ésimo número de la secuencia de Fibonacci.',
                                'considerations' => [
                                    '0 ≤ n ≤ 40',
                                    'La secuencia comienza: 0, 1, 1, 2, 3, 5, 8, 13...',
                                    'F(0) = 0, F(1) = 1, y F(n) = F(n-1) + F(n-2) para n >= 2.',
                                    'Usá un bucle para calcular el valor iterativamente.',
                                    'No uses print(); retorná el número resultante.',
                                ],
                            ]),
                        ],
                    ],
                ],
            ],
            [
                'name' => 'Tema 3',
                'slug' => 'tema-3',
                'title' => 'Ciclos y funciones',
                'description' => 'Práctica inicial de repetición y funciones reutilizables.',
                'position' => 3,
                'topics' => [
                    [
                        'name' => 'Ciclos y funciones',
                        'slug' => 'ciclos-y-funciones',
                        'description' => 'Uso de for, while, parámetros y retorno de valores.',
                        'position' => 1,
                        'exercises' => [
                            $this->exercise('01', 'Contar vocales', $this->contarVocalesDescription(), 'contar_vocales', "def contar_vocales(texto):\n    return None\n", [
                                ['arguments' => ['hola mundo'], 'expected' => 4, 'is_public' => true],
                                ['arguments' => ['aeiou'], 'expected' => 5, 'is_public' => true],
                                ['arguments' => ['xyz'], 'expected' => 0, 'is_public' => false],
                                ['arguments' => ['Programacion en Python'], 'expected' => 8, 'is_public' => false],
                                ['arguments' => [''], 'expected' => 0, 'is_public' => false],
                            ], 1, [
                                'input_description' => 'La función recibirá una cadena de texto que puede contener letras mayúsculas y minúsculas. No uses input() dentro de la función.',
                                'output_description' => 'La función debe retornar la cantidad total de vocales (a, e, i, o, u) en el texto, sin distinguir entre mayúsculas y minúsculas.',
                                'considerations' => [
                                    'El texto puede tener hasta 1000 caracteres.',
                                    'Contá tanto vocales mayúsculas como minúsculas.',
                                    'Usá un bucle for para recorrer cada carácter.',
                                    'No uses print(); retorná el número total.',
                                ],
                            ]),
                            $this->exercise('02', 'Máximo común divisor', $this->mcdDescription(), 'maximo_comun_divisor', "def maximo_comun_divisor(a, b):\n    return None\n", [
                                ['arguments' => [12, 8], 'expected' => 4, 'is_public' => true],
                                ['arguments' => [17, 13], 'expected' => 1, 'is_public' => true],
                                ['arguments' => [100, 25], 'expected' => 25, 'is_public' => false],
                                ['arguments' => [48, 18], 'expected' => 6, 'is_public' => false],
                                ['arguments' => [7, 7], 'expected' => 7, 'is_public' => false],
                            ], 2, [
                                'input_description' => 'La función recibirá dos enteros positivos a y b. No uses input() dentro de la función.',
                                'output_description' => 'La función debe retornar el máximo común divisor (MCD) de a y b.',
                                'considerations' => [
                                    '1 ≤ a, b ≤ 10000',
                                    'Podés usar el algoritmo de Euclides con un bucle while.',
                                    'El MCD es el mayor número que divide exactamente a ambos.',
                                    'No uses print(); retorná el número resultante.',
                                ],
                            ]),
                            $this->exercise('03', '¿Es primo?', $this->esPrimoDescription(), 'es_primo', "def es_primo(n):\n    return None\n", [
                                ['arguments' => [7], 'expected' => 'SI', 'is_public' => true],
                                ['arguments' => [4], 'expected' => 'NO', 'is_public' => true],
                                ['arguments' => [2], 'expected' => 'SI', 'is_public' => false],
                                ['arguments' => [1], 'expected' => 'NO', 'is_public' => false],
                                ['arguments' => [97], 'expected' => 'SI', 'is_public' => false],
                                ['arguments' => [100], 'expected' => 'NO', 'is_public' => false],
                            ], 3, [
                                'input_description' => 'La función recibirá un entero positivo n. No uses input() dentro de la función.',
                                'output_description' => 'La función debe retornar "SI" si n es un número primo, y "NO" en caso contrario.',
                                'considerations' => [
                                    '1 ≤ n ≤ 10000',
                                    'Un número primo solo es divisible por 1 y por sí mismo.',
                                    'El 1 no se considera primo.',
                                    'Usá un bucle para verificar si tiene divisores.',
                                    'No uses print(); retorná exactamente "SI" o "NO".',
                                ],
                            ]),
                            $this->exercise('04', 'Tabla de multiplicar', $this->tablaMultiplicarDescription(), 'tabla_multiplicar', "def tabla_multiplicar(n):\n    return None\n", [
                                ['arguments' => [5], 'expected' => '5x1=5\n5x2=10\n5x3=15\n5x4=20\n5x5=25\n5x6=30\n5x7=35\n5x8=40\n5x9=45\n5x10=50', 'is_public' => true],
                                ['arguments' => [2], 'expected' => '2x1=2\n2x2=4\n2x3=6\n2x4=8\n2x5=10\n2x6=12\n2x7=14\n2x8=16\n2x9=18\n2x10=20', 'is_public' => false],
                                ['arguments' => [1], 'expected' => '1x1=1\n1x2=2\n1x3=3\n1x4=4\n1x5=5\n1x6=6\n1x7=7\n1x8=8\n1x9=9\n1x10=10', 'is_public' => false],
                            ], 4, [
                                'input_description' => 'La función recibirá un entero positivo n. No uses input() dentro de la función.',
                                'output_description' => 'La función debe retornar una cadena con la tabla de multiplicar de n, desde n×1 hasta n×10, cada operación en una línea separada.',
                                'considerations' => [
                                    '1 ≤ n ≤ 20',
                                    'Cada línea debe tener el formato: nx1=n, nx2=2n, etc.',
                                    'Usá un bucle for del 1 al 10.',
                                    'No uses print(); retorná la cadena completa.',
                                ],
                            ]),
                            $this->exercise('05', 'Invertir número', $this->invertirNumeroDescription(), 'invertir_numero', "def invertir_numero(n):\n    return None\n", [
                                ['arguments' => [123], 'expected' => 321, 'is_public' => true],
                                ['arguments' => [90], 'expected' => 9, 'is_public' => true],
                                ['arguments' => [7], 'expected' => 7, 'is_public' => false],
                                ['arguments' => [1000], 'expected' => 1, 'is_public' => false],
                                ['arguments' => [5040], 'expected' => 405, 'is_public' => false],
                            ], 5, [
                                'input_description' => 'La función recibirá un entero positivo n. No uses input() dentro de la función.',
                                'output_description' => 'La función debe retornar el número con sus dígitos invertidos.',
                                'considerations' => [
                                    '1 ≤ n ≤ 10000',
                                    'Si el número termina en 0, el invertido no debe tener ceros a la izquierda.',
                                    'Usá un bucle while con el operador módulo (%) y división entera (//).',
                                    'No uses print(); retorná el número resultante.',
                                ],
                            ]),
                        ],
                    ],
                ],
            ],
        ];
    }

    private function holaMundoDescription(): string
    {
        return <<<'TEXT'
Dicen los viejos que en este país el latín era una asignatura obligatoria por la que todos los estudiantes de bachillerato tenían que pasar.

Dicen los viejos que el primer día de clase de latín cualquiera esperaba que los alumnos salieran sabiendo el "rosa rosae".

Dicen los viejos que esa era la primera declinación.

Quizá, dentro de muchos años, nosotros seamos los viejos que contemos batallitas de cómo se enseñaba informática. Y quizá entonces, digamos que en la primera clase de cualquier curso en el que se explicara un lenguaje de programación, se tenía que salir habiendo escrito "un hola mundo".

Y eso es lo que vamos a hacer. Escribir una función que devuelva "Hola mundo." cuando n sea mayor que 0, y una cadena vacía cuando n sea menor o igual que 0.
TEXT;
    }

    private function cinematicaDescription(): string
    {
        return <<<'TEXT'
Javier es profesor de física, y está comenzando a explicar a sus alumnos la cinemática, la rama de la física que describe el movimiento de los objetos sólidos sin considerar las causas que lo originan, estudiando su trayectoria en función del tiempo. Para ello se basa en conceptos como velocidad y aceleración.

Por ahora les ha explicado que la velocidad se determina como el cociente entre el desplazamiento y el tiempo empleado en recorrerlo, según la ecuación velocidad = desplazamiento / tiempo.

Para que se familiaricen con esta fórmula, les va a proponer una serie de preguntas cortas, donde les proporcionará dos de los datos: desplazamiento, tiempo o velocidad. El dato faltante llegará como None y la función deberá contestar con el tercero.
TEXT;
    }

    private function finDeMesDescription(): string
    {
        return <<<'TEXT'
A mí no me asusta el fin del mundo; me asusta el fin de mes, porque no siempre consigo que mis ingresos lleguen conmigo. Los gastos se acumulan, y no sé qué más hacer para estirar mi triste sueldo.

Creo que el primer paso para mejorar mi situación es hacer una estimación de lo bien o lo mal que me va a ir un mes, en función de los ingresos y los gastos previstos. Sé cuánto dinero tengo en el banco al principio, y sé cuánto va a variar.

Ayudame a saber si llegaré a fin de mes con dinero en el banco.
TEXT;
    }

    private function ventasDescription(): string
    {
        return <<<'TEXT'
Debido a la crisis, el bar de Javier ha notado un descenso de las consumiciones. Además, según dicen en los telediarios, la ley antitabaco le está perjudicando aún más. Como no termina de creerse todo lo que dicen en la televisión, ha decidido hacer un estudio de mercado semanal de su establecimiento.

Para ello, ha estado apuntando la caja diaria que se ha realizado en las últimas semanas. Le gustaría saber qué día de la semana se producen el mayor y el menor número de ventas, y si las ventas del domingo superan a la media semanal. De esta manera podrá establecer estrategias de marketing que le permitan recuperar algo de las ganancias perdidas.

Javier abre su bar todos los días menos los lunes, que utiliza para descansar. Para evitar leer listas o entradas completas, la función recibirá las ventas de martes a domingo como parámetros separados.
TEXT;
    }

    private function camposDeFutbolDescription(): string
    {
        return <<<'TEXT'
Según el Sistema Internacional de Unidades, para medir superficies debe utilizarse el metro cuadrado, que es el área en el interior de un cuadrado cuyos lados miden exactamente un metro.

Pero cuando los periodistas tienen que hablar sobre la superficie quemada en un incendio forestal, el espacio arrasado por unas inundaciones, o la cantidad de cultivo echado a perder por un inoportuno granizo, no suelen llevar en el bolsillo cesio 133 para empezar a medir.

La solución, aceptada por el Comité Internacional de Periodistas, es medir la superficie en campos de fútbol, que es algo mucho más fácil de hacer a ojo. Especialmente porque el tamaño de un campo de fútbol es algo impreciso; el largo admitido puede estar entre 90 y 120 metros, y el ancho entre 45 y 90.

Dada una superficie en metros cuadrados y una estimación en campos de fútbol, debemos decidir si existe un campo de dimensiones legales que haga correcta esa estimación.
TEXT;
    }

    private function meCasoDescription(): string
    {
        return <<<'TEXT'
Cada vez que un familiar o un amigo dice las temidas palabras "¡Me caso!", mientras la cara pone gesto de alegría la cartera echa a temblar. Luego viene la hipocresía de la invitación. ¿Pero cómo que "invitación"? La RAE lo deja bien claro: una acepción de invitar es "Pagar el gasto que haga o haya hecho otra persona, por gentileza hacia ella".

Esta opinión dura hasta que quien se casa eres tú. Y es que esto de las bodas es muy bonito, un día inolvidable y todo lo que quieras. Pero el que imprime las invitaciones, el que hace los obsequios para los invitados y el del banquete quieren su dinero, por mucho que feliciten.

Ayudá a sumar todos los gastos de la boda para saber cuánto costará la celebración.
TEXT;
    }

    private function sumaDeDigitosDescription(): string
    {
        return <<<'TEXT'
A los matemáticos les fascinan los números con propiedades curiosas. Una de las operaciones más simples que se pueden hacer con un número es sumar sus dígitos. Por ejemplo, la suma de los dígitos de 123 es 1 + 2 + 3 = 6.

Este cálculo tiene aplicaciones interesantes: se usa para verificar códigos de barras, números de tarjetas de crédito, y hasta en algunos algoritmos de criptografía básicos.

Tu tarea es escribir una función que, dado un número entero positivo, devuelva la suma de todos sus dígitos.
TEXT;
    }

    private function numeroPerfectoDescription(): string
    {
        return <<<'TEXT'
Los antiguos griegos ya conocían ciertos números que consideraban especiales. Un número perfecto es aquel que es igual a la suma de todos sus divisores propios (es decir, todos los números que lo dividen exactamente, excluyendo al propio número).

El primer número perfecto es 6, ya que sus divisores propios son 1, 2 y 3, y 1 + 2 + 3 = 6. El siguiente es 28, porque 1 + 2 + 4 + 7 + 14 = 28. Los pitagóricos atribuían propiedades místicas a estos números.

Escribí una función que determine si un número dado es perfecto o no.
TEXT;
    }

    private function factorialDescription(): string
    {
        return <<<'TEXT'
El factorial de un número n, denotado como n!, es el producto de todos los números enteros positivos desde 1 hasta n. Por ejemplo, 5! = 5 × 4 × 3 × 2 × 1 = 120.

El factorial aparece constantemente en matemáticas, especialmente en combinatoria y probabilidad. Si querés saber de cuántas maneras se pueden ordenar 5 libros en un estante, la respuesta es 5! = 120.

Por definición, el factorial de 0 es 1. Escribí una función que calcule el factorial de un número dado usando un bucle.
TEXT;
    }

    private function fibonacciDescription(): string
    {
        return <<<'TEXT'
Leonardo de Pisa, más conocido como Fibonacci, describió en el siglo XIII una secuencia numérica que aparece una y otra vez en la naturaleza: en la disposición de las hojas de las plantas, en las espirales de las piñas y girasoles, e incluso en la proporción áurea.

La secuencia comienza con 0 y 1, y cada número posterior es la suma de los dos anteriores: 0, 1, 1, 2, 3, 5, 8, 13, 21, 34, 55...

Escribí una función que, dado un número n, devuelva el n-ésimo número de la secuencia de Fibonacci. Usá un bucle para calcularlo de forma eficiente.
TEXT;
    }

    private function contarVocalesDescription(): string
    {
        return <<<'TEXT'
Los criptógrafos y lingüistas a menudo necesitan analizar la frecuencia de las letras en un texto. En español, las vocales son las letras más frecuentes, y contarlas puede ser el primer paso para análisis más complejos.

Ya sea para crear un juego de palabras, analizar patrones en textos antiguos, o simplemente por curiosidad estadística, saber cuántas vocales contiene un texto es una tarea fundamental.

Escribí una función que reciba un texto y devuelva cuántas vocales contiene, sin distinguir entre mayúsculas y minúsculas.
TEXT;
    }

    private function mcdDescription(): string
    {
        return <<<'TEXT'
Euclides de Alejandría, considerado el padre de la geometría, también nos legó uno de los algoritmos más antiguos y elegantes de la historia: el algoritmo para calcular el máximo común divisor de dos números.

El máximo común divisor (MCD) de dos números es el mayor número que divide a ambos exactamente. Este concepto es fundamental en matemáticas y tiene aplicaciones prácticas en la simplificación de fracciones, la criptografía RSA, y hasta en la música para calcular ritmos.

Escribí una función que calcule el MCD de dos números usando el algoritmo de Euclides con un bucle.
TEXT;
    }

    private function esPrimoDescription(): string
    {
        return <<<'TEXT'
Los números primos son los "átomos" de la aritmética: todo número entero mayor que 1 se puede expresar como producto de primos de manera única. Desde la antigüedad, los matemáticos han quedado fascinados por estos números que solo son divisibles por 1 y por sí mismos.

Hoy en día, los primos son la base de la seguridad en internet. Los sistemas de cifrado que protegen tus contraseñas y transacciones bancarias dependen de la dificultad de factorizar números grandes en sus primos.

Escribí una función que determine si un número dado es primo o no.
TEXT;
    }

    private function tablaMultiplicarDescription(): string
    {
        return <<<'TEXT'
Todo estudiante de primaria ha tenido que memorizar las tablas de multiplicar. Son una herramienta fundamental que usamos constantemente, desde calcular descuentos en una tienda hasta determinar cuántos ingredientes necesitamos para una receta.

Aunque parezca una tarea simple, generar la tabla de multiplicar de un número es un excelente ejercicio para practicar bucles y formateo de texto en programación.

Escribí una función que, dado un número, devuelva su tabla de multiplicar completa (del 1 al 10), con cada operación en una línea separada.
TEXT;
    }

    private function invertirNumeroDescription(): string
    {
        return <<<'TEXT'
A veces necesitamos manipular los dígitos de un número: para verificar palíndromos numéricos, para crear códigos de verificación, o simplemente como parte de algoritmos más complejos.

Invertir un número significa tomar sus dígitos y reordenarlos de último a primero. Por ejemplo, 123 invertido es 321. Hay que tener cuidado con los ceros: 90 invertido debe ser 9, no 09.

Escribí una función que reciba un número entero positivo y devuelva el número con sus dígitos invertidos.
TEXT;
    }

    /**
     * @param  array<int, array{arguments: array<int, mixed>, expected: mixed, is_public: bool, tolerance?: float}>  $testCases
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function exercise(string $number, string $title, string $description, string $functionName, string $starterCode, array $testCases, int $position, array $extra = []): array
    {
        return array_merge([
            'number' => $number,
            'title' => $title,
            'description' => $description,
            'exercise_type' => 'function',
            'function_name' => $functionName,
            'input_description' => 'La función recibirá los valores como parámetros. No uses input() dentro de la función.',
            'output_description' => 'La función debe retornar el resultado esperado. No uses print() para responder.',
            'examples' => $this->publicExamples($testCases),
            'considerations' => [
                'Escribí solo la función solicitada.',
                'La plataforma ejecutará los casos de prueba automáticamente.',
            ],
            'starter_code' => $starterCode,
            'test_cases' => $testCases,
            'difficulty' => 'basic',
            'position' => $position,
        ], $extra);
    }

    /**
     * @param  array<int, array{arguments: array<int, mixed>, expected: mixed, is_public: bool, tolerance?: float}>  $testCases
     * @return array<int, array{arguments: array<int, mixed>, expected: mixed}>
     */
    private function publicExamples(array $testCases): array
    {
        return array_values(array_map(
            fn (array $testCase): array => [
                'arguments' => $testCase['arguments'],
                'expected' => $testCase['expected'],
            ],
            array_filter($testCases, fn (array $testCase): bool => $testCase['is_public']),
        ));
    }
}