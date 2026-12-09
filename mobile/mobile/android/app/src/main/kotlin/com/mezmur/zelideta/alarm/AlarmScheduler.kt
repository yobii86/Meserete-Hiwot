package com.mezmur.zelideta.alarm

import android.app.AlarmManager
import android.app.NotificationManager
import android.app.PendingIntent
import android.content.Context
import android.content.Intent
import android.os.Build
import org.json.JSONObject
import java.util.Calendar

/**
 * Canonical native Android alarm scheduler backed by AlarmManager + SharedPreferences.
 * Handles exact/inexact fallback, repeat occurrence advancement (daily/weekly/monthly),
 * and reconciliation across reboot, app update, time change, and timezone change.
 */
object AlarmScheduler {

    private const val PREFS_NAME = "mz_alarm_registry"

    fun canScheduleExactAlarms(context: Context): Boolean {
        return if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S) {
            val am = context.getSystemService(Context.ALARM_SERVICE) as? AlarmManager
            am?.canScheduleExactAlarms() ?: true
        } else {
            true
        }
    }

    fun canUseFullScreenIntent(context: Context): Boolean {
        return if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.UPSIDE_DOWN_CAKE) {
            val nm = context.getSystemService(Context.NOTIFICATION_SERVICE) as? NotificationManager
            nm?.canUseFullScreenIntent() ?: true
        } else {
            true
        }
    }

    fun schedule(
        context: Context,
        alarmId: Int,
        timestampMs: Long,
        programId: Int,
        title: String,
        body: String,
        payload: String,
        repeat: String = "none"
    ): Boolean {
        if (timestampMs <= System.currentTimeMillis()) return false

        val am = context.getSystemService(Context.ALARM_SERVICE) as? AlarmManager ?: return false

        val intent = Intent(context, AlarmReceiver::class.java).apply {
            action = AlarmReceiver.ACTION_TRIGGER_ALARM
            putExtra("alarm_id", alarmId)
            putExtra("program_id", programId)
            putExtra("title", title)
            putExtra("body", body)
            putExtra("payload", payload)
            putExtra("repeat", repeat)
        }

        val flags = PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE
        val pendingIntent = PendingIntent.getBroadcast(context, alarmId, intent, flags)

        try {
            val exactAllowed = canScheduleExactAlarms(context)
            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.M) {
                if (exactAllowed) {
                    am.setExactAndAllowWhileIdle(AlarmManager.RTC_WAKEUP, timestampMs, pendingIntent)
                } else {
                    am.setAndAllowWhileIdle(AlarmManager.RTC_WAKEUP, timestampMs, pendingIntent)
                }
            } else {
                am.setExact(AlarmManager.RTC_WAKEUP, timestampMs, pendingIntent)
            }
        } catch (_: SecurityException) {
            // Fallback if exact-alarm permission is revoked at runtime
            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.M) {
                am.setAndAllowWhileIdle(AlarmManager.RTC_WAKEUP, timestampMs, pendingIntent)
            } else {
                am.set(AlarmManager.RTC_WAKEUP, timestampMs, pendingIntent)
            }
        }

        saveAlarm(context, alarmId, timestampMs, programId, title, body, payload, repeat)
        return true
    }

    /**
     * Called when an alarm fires: removes one-shot alarms from registry so they cannot re-fire
     * after reboot/time-change, or schedules the next occurrence for repeating alarms.
     */
    fun onAlarmFired(context: Context, alarmId: Int) {
        val prefs = context.getSharedPreferences(PREFS_NAME, Context.MODE_PRIVATE)
        val jsonStr = prefs.getString(alarmId.toString(), null) ?: return
        try {
            val obj = JSONObject(jsonStr)
            val repeat = obj.optString("repeat", "none")
            val prevTime = obj.optLong("time", 0L)
            if (repeat == "none" || prevTime <= 0L) {
                removeAlarm(context, alarmId)
                return
            }

            val cal = Calendar.getInstance().apply { timeInMillis = prevTime }
            val now = System.currentTimeMillis()
            do {
                when (repeat) {
                    "daily" -> cal.add(Calendar.DAY_OF_YEAR, 1)
                    "weekly" -> cal.add(Calendar.WEEK_OF_YEAR, 1)
                    "monthly" -> cal.add(Calendar.MONTH, 1)
                    else -> {
                        removeAlarm(context, alarmId)
                        return
                    }
                }
            } while (cal.timeInMillis <= now)

            schedule(
                context = context,
                alarmId = alarmId,
                timestampMs = cal.timeInMillis,
                programId = obj.optInt("program_id", 0),
                title = obj.optString("title", "መርሐ ግብር"),
                body = obj.optString("body", ""),
                payload = obj.optString("payload", "alarm:0"),
                repeat = repeat
            )
        } catch (_: Exception) {
            removeAlarm(context, alarmId)
        }
    }

    fun cancel(context: Context, alarmId: Int) {
        val am = context.getSystemService(Context.ALARM_SERVICE) as? AlarmManager
        val intent = Intent(context, AlarmReceiver::class.java).apply {
            action = AlarmReceiver.ACTION_TRIGGER_ALARM
        }
        val flags = PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE
        val pendingIntent = PendingIntent.getBroadcast(context, alarmId, intent, flags)
        am?.cancel(pendingIntent)
        pendingIntent.cancel()

        removeAlarm(context, alarmId)
    }

    fun cancelAll(context: Context) {
        val prefs = context.getSharedPreferences(PREFS_NAME, Context.MODE_PRIVATE)
        val keys = prefs.all.keys.toList()
        for (key in keys) {
            val id = key.toIntOrNull() ?: continue
            cancel(context, id)
        }
        prefs.edit().clear().apply()
    }

    fun rescheduleAll(context: Context, timezoneChanged: Boolean = false) {
        val prefs = context.getSharedPreferences(PREFS_NAME, Context.MODE_PRIVATE)
        val now = System.currentTimeMillis()
        val entries = prefs.all.toMap()

        for ((key, value) in entries) {
            val id = key.toIntOrNull() ?: continue
            val jsonStr = value as? String ?: continue
            try {
                val obj = JSONObject(jsonStr)
                var time = obj.optLong("time", 0L)
                val repeat = obj.optString("repeat", "none")

                if (timezoneChanged && obj.has("wall_hour") && obj.has("wall_minute")) {
                    val cal = Calendar.getInstance().apply {
                        timeInMillis = time
                        set(Calendar.HOUR_OF_DAY, obj.optInt("wall_hour", get(Calendar.HOUR_OF_DAY)))
                        set(Calendar.MINUTE, obj.optInt("wall_minute", get(Calendar.MINUTE)))
                        set(Calendar.SECOND, 0)
                        set(Calendar.MILLISECOND, 0)
                    }
                    time = cal.timeInMillis
                }

                if (time <= now && repeat != "none") {
                    val cal = Calendar.getInstance().apply { timeInMillis = time }
                    while (cal.timeInMillis <= now) {
                        when (repeat) {
                            "daily" -> cal.add(Calendar.DAY_OF_YEAR, 1)
                            "weekly" -> cal.add(Calendar.WEEK_OF_YEAR, 1)
                            "monthly" -> cal.add(Calendar.MONTH, 1)
                            else -> break
                        }
                    }
                    time = cal.timeInMillis
                }

                if (time > now) {
                    val programId = obj.optInt("program_id", 0)
                    val title = obj.optString("title", "መርሐ ግብር")
                    val body = obj.optString("body", "")
                    val payload = obj.optString("payload", "alarm:$programId")
                    schedule(context, id, time, programId, title, body, payload, repeat)
                } else {
                    prefs.edit().remove(key).apply()
                }
            } catch (_: Exception) {}
        }
    }

    private fun saveAlarm(
        context: Context,
        alarmId: Int,
        timestampMs: Long,
        programId: Int,
        title: String,
        body: String,
        payload: String,
        repeat: String
    ) {
        val cal = Calendar.getInstance().apply { timeInMillis = timestampMs }
        val prefs = context.getSharedPreferences(PREFS_NAME, Context.MODE_PRIVATE)
        val obj = JSONObject().apply {
            put("id", alarmId)
            put("time", timestampMs)
            put("program_id", programId)
            put("title", title)
            put("body", body)
            put("payload", payload)
            put("repeat", repeat)
            put("wall_hour", cal.get(Calendar.HOUR_OF_DAY))
            put("wall_minute", cal.get(Calendar.MINUTE))
        }
        prefs.edit().putString(alarmId.toString(), obj.toString()).apply()
    }

    private fun removeAlarm(context: Context, alarmId: Int) {
        val prefs = context.getSharedPreferences(PREFS_NAME, Context.MODE_PRIVATE)
        prefs.edit().remove(alarmId.toString()).apply()
    }

    fun getAllScheduled(context: Context): List<Map<String, Any>> {
        val prefs = context.getSharedPreferences(PREFS_NAME, Context.MODE_PRIVATE)
        val list = mutableListOf<Map<String, Any>>()
        val now = System.currentTimeMillis()

        for ((_, value) in prefs.all) {
            val jsonStr = value as? String ?: continue
            try {
                val obj = JSONObject(jsonStr)
                val time = obj.optLong("time", 0L)
                if (time > now) {
                    list.add(
                        mapOf(
                            "id" to obj.optInt("id"),
                            "time" to time,
                            "program_id" to obj.optInt("program_id"),
                            "title" to obj.optString("title"),
                            "body" to obj.optString("body"),
                            "payload" to obj.optString("payload"),
                            "repeat" to obj.optString("repeat", "none")
                        )
                    )
                }
            } catch (_: Exception) {}
        }
        return list
    }
}
