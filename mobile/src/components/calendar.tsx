import { useState } from 'react';
import { Pressable, StyleSheet, Text, View } from 'react-native';

import { colors } from '@/theme';

export type DayMark = 'paid' | 'missed' | 'today' | 'upcoming';

const weekdays = ['Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su'];
const weeks = [0, 1, 2, 3, 4, 5];
const months = [
  'January',
  'February',
  'March',
  'April',
  'May',
  'June',
  'July',
  'August',
  'September',
  'October',
  'November',
  'December',
];
const legend: [string, DayMark][] = [
  ['Paid', 'paid'],
  ['Missed', 'missed'],
  ['Today', 'today'],
  ['Upcoming', 'upcoming'],
];

const pad = (value: number) => String(value).padStart(2, '0');
const toKey = (day: Date) => `${day.getFullYear()}-${pad(day.getMonth() + 1)}-${pad(day.getDate())}`;

function MonthButton({ label, text, onPress }: { label: string; text: string; onPress: () => void }) {
  return (
    <Pressable accessibilityRole="button" accessibilityLabel={label} hitSlop={8} style={styles.arrow} onPress={onPress}>
      <Text style={styles.arrowText}>{text}</Text>
    </Pressable>
  );
}

/** Month is zero-based, as in Date. */
type Props = { year: number; month: number; marks: Record<string, DayMark> };

export function PaymentCalendar({ year, month, marks }: Props) {
  const [offset, setOffset] = useState(0);
  const first = new Date(year, month + offset, 1);
  const leadingDays = (first.getDay() + 6) % 7;
  const days = Array.from(
    { length: 42 },
    (_, index) => new Date(first.getFullYear(), first.getMonth(), index - leadingDays + 1),
  );

  const backgroundOf = (day: Date) => {
    const mark = marks[toKey(day)];

    if (mark) {
      return colors[mark];
    }

    return day.getMonth() === first.getMonth() ? colors.white : colors.otherMonth;
  };

  return (
    <>
      <View style={styles.legend}>
        {legend.map(([label, mark]) => (
          <View key={mark} style={styles.legendItem}>
            <View style={[styles.legendBox, { backgroundColor: colors[mark] }]} />
            <Text style={styles.legendText}>{label}</Text>
          </View>
        ))}
      </View>
      <View style={styles.calendar}>
        <View style={styles.header}>
          <MonthButton label="Previous month" text="<" onPress={() => setOffset(offset - 1)} />
          <Text style={styles.month}>
            {months[first.getMonth()]} {first.getFullYear()}
          </Text>
          <MonthButton label="Next month" text=">" onPress={() => setOffset(offset + 1)} />
        </View>
        <View style={styles.week}>
          {weekdays.map((weekday) => (
            <Text key={weekday} style={styles.weekday}>
              {weekday}
            </Text>
          ))}
        </View>
        {weeks.map((week) => (
          <View key={week} style={styles.week}>
            {days.slice(week * 7, week * 7 + 7).map((day) => {
              const key = toKey(day);
              const mark = marks[key];

              return (
                <View
                  key={key}
                  accessible
                  accessibilityLabel={mark ? `${key}, ${mark}` : key}
                  style={[styles.day, { backgroundColor: backgroundOf(day) }]}
                >
                  <Text style={[styles.dayText, mark === 'today' && styles.todayText]}>{day.getDate()}</Text>
                </View>
              );
            })}
          </View>
        ))}
      </View>
    </>
  );
}

const styles = StyleSheet.create({
  legend: { flexDirection: 'row', justifyContent: 'space-around', paddingVertical: 9 },
  legendItem: { flexDirection: 'row', alignItems: 'center', gap: 5 },
  legendBox: { width: 14, height: 14, borderWidth: 1, borderColor: '#82B366' },
  legendText: { color: colors.white, fontSize: 15, fontWeight: '700' },
  calendar: {
    paddingHorizontal: 20,
    paddingVertical: 6,
    borderWidth: 1.5,
    borderColor: colors.line,
    borderRadius: 7,
    backgroundColor: colors.white,
  },
  header: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', marginBottom: 2 },
  arrow: { width: 58, alignItems: 'center', borderWidth: 1, borderColor: '#999999', borderRadius: 4 },
  arrowText: { color: colors.greenDark, fontSize: 17, fontWeight: '700' },
  month: { color: colors.greenDark, fontSize: 16 },
  week: { flexDirection: 'row' },
  weekday: { flex: 1, color: colors.greenDark, fontSize: 15, textAlign: 'center' },
  day: { flex: 1, alignItems: 'center', borderWidth: 0.5, borderColor: '#999999' },
  dayText: { color: colors.greenDark, fontSize: 15, lineHeight: 20 },
  todayText: { color: colors.white },
});
