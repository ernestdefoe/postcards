import app from 'flarum/forum/app';

/** "3m", "2h", "4d", then a short date: a footer has no room for "3 minutes ago". */
export default function shortAgo(time: Date | null | undefined): string {
  if (!time) return '';

  const minutes = Math.max(0, dayjs().diff(time, 'minute'));

  if (minutes < 60) return app.translator.trans('ernestdefoe-postcards.forum.card.minutes', { count: Math.max(1, minutes) }, true);
  if (minutes < 1440) return app.translator.trans('ernestdefoe-postcards.forum.card.hours', { count: Math.floor(minutes / 60) }, true);
  if (minutes < 10080) return app.translator.trans('ernestdefoe-postcards.forum.card.days', { count: Math.floor(minutes / 1440) }, true);

  return app.translator.formatDateTime(dayjs(time), 'core.lib.datetime_formats.humanTimeShort');
}
